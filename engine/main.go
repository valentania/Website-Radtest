package main

import (
	"context"
	"encoding/csv"
	"flag"
	"fmt"
	"io"
	"net/http"
	"net/http/httptrace"
	"net/url"
	"os"
	"os/signal"
	"strconv"
	"strings"
	"sync"
	"sync/atomic"
	"syscall"
	"time"
)

type multi []string

func (m *multi) String() string     { return strings.Join(*m, ",") }
func (m *multi) Set(v string) error { *m = append(*m, v); return nil }

type row struct {
	ts, elapsed, latency, bytes, sent int64
	code, msg, thread, failure        string
	ok                                bool
}

func fatal(msg string) {
	fmt.Fprintln(os.Stderr, "error:", msg)
	os.Exit(2)
}

func clean(s string) string {
	s = strings.ReplaceAll(s, "\n", " ")
	return strings.ReplaceAll(s, "\r", " ")
}

func main() {
	target := flag.String("url", "", "target URL (http/https)")
	method := flag.String("method", "GET", "GET or POST")
	users := flag.Int("users", 1, "virtual users")
	ramp := flag.Int("ramp", 0, "ramp-up seconds")
	dur := flag.Int("duration", 10, "duration seconds")
	rate := flag.Int("rate", 0, "max requests per second (0 = unlimited)")
	body := flag.String("body", "", "request body (POST only)")
	ctype := flag.String("content-type", "application/json", "content type for body")
	out := flag.String("out", "result.csv", "output CSV path")
	timeout := flag.Int("timeout", 30, "request timeout seconds")
	progress := flag.String("progress", "", "progress JSON path")
	eventsPath := flag.String("events", "", "events log path")
	headersFile := flag.String("headers-file", "", "file with extra request headers, one per line, removed after reading")
	mode := flag.String("mode", "vu", "vu or rate")
	maxVUs := flag.Int("maxvus", 100, "max simultaneous requests in rate mode")
	warm := flag.Int("warmup", 0, "warm-up seconds before measuring (results discarded)")
	stagesArg := flag.String("stages", "", "stages as duration:target,... (overrides -duration and -users)")
	thinkMin := flag.Int("think-min", 0, "think time minimum in milliseconds")
	thinkMax := flag.Int("think-max", 0, "think time maximum in milliseconds")
	showVersion := flag.Bool("version", false, "print version and exit")
	var params multi
	flag.Var(&params, "param", "query parameter name=value (repeatable)")
	flag.Parse()
	if *thinkMin < 0 || *thinkMax < *thinkMin || *thinkMax > 60000 {
		fatal("invalid think time")
	}
	thinkMinMs, thinkMaxMs = *thinkMin, *thinkMax

	if *showVersion {
		fmt.Println("radload 1.5.0")
		return
	}

	u, err := url.Parse(*target)
	if err != nil || (u.Scheme != "http" && u.Scheme != "https") || u.Host == "" {
		fatal("invalid url")
	}
	*method = strings.ToUpper(*method)
	if *method != "GET" && *method != "POST" {
		fatal("method must be GET or POST")
	}
	if *users < 1 || *users > 10000 || *dur < 1 || *ramp < 0 || *rate < 0 || *rate > 100000 || *timeout < 1 {
		fatal("invalid numeric option")
	}
	if *mode != "vu" && *mode != "rate" {
		fatal("mode must be vu or rate")
	}
	if *maxVUs < 1 || *maxVUs > 10000 {
		fatal("invalid maxvus")
	}
	if *mode == "rate" && *rate < 1 {
		fatal("rate mode needs -rate >= 1")
	}

	var stages []stage
	if *stagesArg != "" {
		var stTotal, stMax int
		stages, stTotal, stMax, err = parseStages(*stagesArg)
		if err != nil {
			fatal(err.Error())
		}
		*dur = stTotal
		*users = stMax
	}

	q := u.Query()
	for _, p := range params {
		kv := strings.SplitN(p, "=", 2)
		if kv[0] == "" {
			continue
		}
		val := ""
		if len(kv) == 2 {
			val = kv[1]
		}
		q.Add(kv[0], val)
	}
	u.RawQuery = q.Encode()
	finalURL := u.String()

	if *warm < 0 || *warm > 600 {
		fatal("invalid warmup")
	}
	if len(stages) > 0 {
		*warm = 0
	}
	*dur += *warm
	ctx, cancel := context.WithTimeout(context.Background(), time.Duration(*dur)*time.Second)
	defer cancel()
	sig := make(chan os.Signal, 1)
	signal.Notify(sig, syscall.SIGINT, syscall.SIGTERM)
	go func() { <-sig; cancel() }()

	conns := *users
	if *mode == "rate" {
		conns = *maxVUs
	}
	tr := &http.Transport{
		MaxIdleConns:        conns,
		MaxIdleConnsPerHost: conns,
		IdleConnTimeout:     30 * time.Second,
		DialContext:         dialPublicContext,
	}
	hdr, err := loadHeaders(*headersFile)
	if err != nil {
		fatal(err.Error())
	}
	client := &http.Client{Transport: hdrRT{dynRT{tr}, hdr}, Timeout: time.Duration(*timeout) * time.Second}

	f, err := os.Create(*out)
	if err != nil {
		fatal("cannot create output file")
	}
	rows := make(chan row, 4096)
	warmEnd := time.Now().Add(time.Duration(*warm) * time.Second).UnixMilli()
	filtered := make(chan row, 4096)
	go func() {
		for r := range rows {
			if r.ts >= warmEnd {
				filtered <- r
			}
		}
		close(filtered)
	}()
	var active, dropped int64
	start := time.Now()

	ev := newEvLog(*eventsPath)
	ev.add(0, "Test started", false)
	done := make(chan struct{})
	go func() {
		w := csv.NewWriter(f)
		w.Write([]string{"timeStamp", "elapsed", "label", "responseCode", "responseMessage", "threadName",
			"dataType", "success", "failureMessage", "bytes", "sentBytes", "grpThreads", "allThreads",
			"URL", "Latency", "IdleTime", "Connect"})
		var total, failed, last int64
		tick := time.NewTicker(time.Second)
		defer tick.Stop()
		for {
			select {
			case r, ok := <-filtered:
				if !ok {
					w.Flush()
					f.Close()
					writeProgress(*progress, int(time.Since(start).Seconds()), *dur, total, failed, 0, 0, atomic.LoadInt64(&dropped))
					ev.close(int(time.Since(start).Seconds()))
					close(done)
					return
				}
				ev.count(r)
				total++
				if !r.ok {
					failed++
				}
				a := strconv.FormatInt(atomic.LoadInt64(&active), 10)
				w.Write([]string{
					strconv.FormatInt(r.ts, 10), strconv.FormatInt(r.elapsed, 10), "HTTP Request",
					r.code, r.msg, r.thread, "text", strconv.FormatBool(r.ok), r.failure,
					strconv.FormatInt(r.bytes, 10), strconv.FormatInt(r.sent, 10), a, a,
					finalURL, strconv.FormatInt(r.latency, 10), "0", "0",
				})
			case <-tick.C:
				w.Flush()
				el := int(time.Since(start).Seconds())
				ac := atomic.LoadInt64(&active)
				fmt.Printf("progress elapsed=%d total=%d failed=%d active=%d\n", el, total, failed, ac)
				writeProgress(*progress, el, *dur, total, failed, ac, total-last, atomic.LoadInt64(&dropped))
				last = total
				ev.tick(el, *warm, stages)
			}
		}
	}()

	if *mode == "rate" {
		runRate(ctx, client, *method, finalURL, *body, *ctype, *rate, *ramp, *maxVUs, rows, &active, &dropped)
		close(rows)
		<-done
		fmt.Println("finished")
		return
	}

	if len(stages) > 0 {
		runStages(ctx, client, *method, finalURL, *body, *ctype, stages, *users, rows, &active)
		close(rows)
		<-done
		fmt.Println("finished")
		return
	}

	var tokens <-chan time.Time
	if *rate > 0 {
		t := time.NewTicker(time.Second / time.Duration(*rate))
		defer t.Stop()
		tokens = t.C
	}

	var wg sync.WaitGroup
	for i := 0; i < *users; i++ {
		wg.Add(1)
		delay := time.Duration(float64(*ramp) * float64(i) / float64(*users) * float64(time.Second))
		go func(id int) {
			defer wg.Done()
			select {
			case <-time.After(delay):
			case <-ctx.Done():
				return
			}
			atomic.AddInt64(&active, 1)
			defer atomic.AddInt64(&active, -1)
			thread := "Thread Group 1-" + strconv.Itoa(id+1)
			for ctx.Err() == nil {
				if tokens != nil {
					select {
					case <-tokens:
					case <-ctx.Done():
						return
					}
				}
				doOne(ctx, client, *method, finalURL, *body, *ctype, thread, rows)
				think(ctx, thinkMinMs, thinkMaxMs)
			}
		}(i)
	}

	wg.Wait()
	close(rows)
	<-done
	fmt.Println("finished")
}

func writeProgress(path string, elapsed, duration int, total, failed, active, rps, dropped int64) {
	if path == "" {
		return
	}
	data := fmt.Sprintf(`{"elapsed":%d,"duration":%d,"total":%d,"failed":%d,"active":%d,"rps":%d,"dropped":%d}`,
		elapsed, duration, total, failed, active, rps, dropped)
	tmp := path + ".tmp"
	if os.WriteFile(tmp, []byte(data), 0644) == nil {
		os.Rename(tmp, path)
	}
}

func runRate(ctx context.Context, client *http.Client, method, target, body, ctype string, rate, ramp, maxVUs int, rows chan<- row, active, dropped *int64) {
	var wg sync.WaitGroup
	var sent, n int64
	start := time.Now()
	tk := time.NewTicker(10 * time.Millisecond)
	defer tk.Stop()
	for {
		select {
		case <-ctx.Done():
			wg.Wait()
			return
		case <-tk.C:
		}
		t := time.Since(start).Seconds()
		r, rp := float64(rate), float64(ramp)
		var expected float64
		switch {
		case rp > 0 && t < rp:
			expected = r * t * t / (2 * rp)
		case rp > 0:
			expected = r * (t - rp/2)
		default:
			expected = r * t
		}
		for float64(sent) < expected {
			sent++
			if atomic.LoadInt64(active) >= int64(maxVUs) {
				atomic.AddInt64(dropped, 1)
				continue
			}
			atomic.AddInt64(active, 1)
			n++
			wg.Add(1)
			go func(id int64) {
				defer wg.Done()
				defer atomic.AddInt64(active, -1)
				doOne(ctx, client, method, target, body, ctype, "Arrival-"+strconv.FormatInt(id%int64(maxVUs)+1, 10), rows)
			}(n)
		}
	}
}

func doOne(ctx context.Context, client *http.Client, method, target, body, ctype, thread string, rows chan<- row) {
	var rd io.Reader
	if method == "POST" && body != "" {
		rd = strings.NewReader(body)
	}
	req, err := http.NewRequestWithContext(ctx, method, target, rd)
	if err != nil {
		return
	}
	if rd != nil {
		req.Header.Set("Content-Type", ctype)
	}
	var first atomic.Int64
	trace := &httptrace.ClientTrace{GotFirstResponseByte: func() { first.Store(time.Now().UnixNano()) }}
	req = req.WithContext(httptrace.WithClientTrace(req.Context(), trace))

	begin := time.Now()
	r := row{ts: begin.UnixMilli(), thread: thread, sent: int64(len(body))}
	resp, err := client.Do(req)
	if err != nil {
		if ctx.Err() != nil {
			return
		}
		r.code, r.msg, r.failure, r.ok = "Error", clean(err.Error()), clean(err.Error()), false
	} else {
		n, _ := io.Copy(io.Discard, resp.Body)
		resp.Body.Close()
		if ctx.Err() != nil {
			return
		}
		r.bytes = n
		r.code = strconv.Itoa(resp.StatusCode)
		r.msg = clean(http.StatusText(resp.StatusCode))
		r.ok = resp.StatusCode < 400
		if !r.ok {
			r.failure = "HTTP " + r.code
		}
	}
	r.elapsed = time.Since(begin).Milliseconds()
	if f := first.Load(); f != 0 {
		r.latency = (f - begin.UnixNano()) / int64(time.Millisecond)
	}
	rows <- r
}
