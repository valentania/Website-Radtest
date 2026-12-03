package main

import (
	"context"
	"fmt"
	"math"
	"net/http"
	"strconv"
	"strings"
	"sync"
	"sync/atomic"
	"time"
)

type stage struct {
	dur    int
	target int
}

// parseStages membaca "30:3,30:0" -> tahap, total detik, target user tertinggi.
func parseStages(s string) ([]stage, int, int, error) {
	parts := strings.Split(s, ",")
	if len(parts) > 20 {
		return nil, 0, 0, fmt.Errorf("too many stages (max 20)")
	}
	var out []stage
	total, maxT := 0, 0
	for _, p := range parts {
		kv := strings.Split(strings.TrimSpace(p), ":")
		if len(kv) != 2 {
			return nil, 0, 0, fmt.Errorf("invalid stage %q, use duration:target", p)
		}
		d, e1 := strconv.Atoi(kv[0])
		t, e2 := strconv.Atoi(kv[1])
		if e1 != nil || e2 != nil || d < 1 || d > 86400 || t < 0 || t > 10000 {
			return nil, 0, 0, fmt.Errorf("invalid stage %q", p)
		}
		out = append(out, stage{d, t})
		total += d
		if t > maxT {
			maxT = t
		}
	}
	if maxT < 1 {
		return nil, 0, 0, fmt.Errorf("at least one stage needs a target of 1 or more")
	}
	if total > 86400 {
		return nil, 0, 0, fmt.Errorf("total duration too long")
	}
	return out, total, maxT, nil
}

// targetAt: jumlah user pada detik ke-t (naik atau turun linear tiap tahap, mulai dari 0).
func targetAt(stages []stage, t float64) int64 {
	prev, start := 0.0, 0.0
	for _, st := range stages {
		end := start + float64(st.dur)
		if t < end {
			frac := (t - start) / float64(st.dur)
			return int64(math.Round(prev + (float64(st.target)-prev)*frac))
		}
		prev = float64(st.target)
		start = end
	}
	return int64(prev)
}

func runStages(ctx context.Context, client *http.Client, method, target, body, ctype string, stages []stage, maxT int, rows chan<- row, active *int64) {
	var cur int64
	var wg sync.WaitGroup
	for i := 0; i < maxT; i++ {
		wg.Add(1)
		go func(id int) {
			defer wg.Done()
			thread := "Stage-" + strconv.Itoa(id+1)
			for ctx.Err() == nil {
				if int64(id) >= atomic.LoadInt64(&cur) {
					select {
					case <-time.After(100 * time.Millisecond):
					case <-ctx.Done():
						return
					}
					continue
				}
				doOne(ctx, client, method, target, body, ctype, thread, rows)
				think(ctx, thinkMinMs, thinkMaxMs)
			}
		}(i)
	}
	start := time.Now()
	tk := time.NewTicker(100 * time.Millisecond)
	defer tk.Stop()
	for {
		select {
		case <-ctx.Done():
			atomic.StoreInt64(active, 0)
			wg.Wait()
			return
		case <-tk.C:
			c := targetAt(stages, time.Since(start).Seconds())
			atomic.StoreInt64(&cur, c)
			atomic.StoreInt64(active, c)
		}
	}
}
