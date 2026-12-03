package main

import (
	crand "crypto/rand"
	"fmt"
	"io"
	"math/rand"
	"net/http"
	"strconv"
	"strings"
)

func uuid4() string {
	b := make([]byte, 16)
	crand.Read(b)
	b[6] = (b[6] & 0x0f) | 0x40
	b[8] = (b[8] & 0x3f) | 0x80
	return fmt.Sprintf("%x-%x-%x-%x-%x", b[0:4], b[4:6], b[6:8], b[8:10], b[10:])
}

func replaceEach(s, token string, gen func() string) string {
	for {
		i := strings.Index(s, token)
		if i < 0 {
			return s
		}
		s = s[:i] + gen() + s[i+len(token):]
	}
}

// expand mengganti {{randomInt}} dan {{uuid}} (juga bentuk ter-encode di URL).
func expand(s string) string {
	if !strings.Contains(s, "{{") && !strings.Contains(s, "%7B%7B") {
		return s
	}
	ri := func() string { return strconv.Itoa(rand.Intn(1000000)) }
	for _, tk := range []string{"{{randomInt}}", "%7B%7BrandomInt%7D%7D"} {
		s = replaceEach(s, tk, ri)
	}
	for _, tk := range []string{"{{uuid}}", "%7B%7Buuid%7D%7D"} {
		s = replaceEach(s, tk, uuid4)
	}
	return s
}

type dynRT struct{ base http.RoundTripper }

func (t dynRT) RoundTrip(r *http.Request) (*http.Response, error) {
	r2 := r.Clone(r.Context())
	u := *r.URL
	u.RawQuery = expand(r.URL.RawQuery)
	r2.URL = &u
	for k, vs := range r2.Header {
		nv := make([]string, len(vs))
		for i, v := range vs {
			nv[i] = expand(v)
		}
		r2.Header[k] = nv
	}
	if r.Body != nil && r.Body != http.NoBody && r.GetBody != nil {
		if rc, err := r.GetBody(); err == nil {
			data, _ := io.ReadAll(rc)
			rc.Close()
			nb := expand(string(data))
			r2.Body = io.NopCloser(strings.NewReader(nb))
			r2.ContentLength = int64(len(nb))
		}
	}
	return t.base.RoundTrip(r2)
}
