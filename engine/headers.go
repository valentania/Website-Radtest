package main

import (
	"bufio"
	"fmt"
	"net/http"
	"os"
	"strings"
)

// hdrRT menambahkan header ke setiap request tanpa mengubah doOne.
type hdrRT struct {
	base http.RoundTripper
	h    http.Header
}

func (t hdrRT) RoundTrip(r *http.Request) (*http.Response, error) {
	r2 := r.Clone(r.Context())
	for k, vs := range t.h {
		r2.Header[k] = vs
	}
	return t.base.RoundTrip(r2)
}

// loadHeaders membaca "Nama: nilai" per baris, lalu menghapus file tersebut
// supaya token tidak tertinggal di disk.
func loadHeaders(path string) (http.Header, error) {
	h := http.Header{}
	if path == "" {
		return h, nil
	}
	f, err := os.Open(path)
	if err != nil {
		return nil, fmt.Errorf("cannot read headers file")
	}
	defer func() {
		f.Close()
		os.Remove(path)
	}()
	sc := bufio.NewScanner(f)
	for sc.Scan() {
		line := strings.TrimSpace(sc.Text())
		i := strings.Index(line, ":")
		if line == "" || i < 1 {
			continue
		}
		name := strings.TrimSpace(line[:i])
		val := strings.TrimSpace(line[i+1:])
		if strings.ContainsAny(name, " \t") {
			continue
		}
		h.Add(name, val)
	}
	return h, sc.Err()
}
