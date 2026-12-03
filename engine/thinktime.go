package main

import (
	"context"
	"math/rand"
	"time"
)

var thinkMinMs, thinkMaxMs int

// think menunggu jeda acak di antara min dan max (milidetik).
func think(ctx context.Context, minMs, maxMs int) {
	if maxMs <= 0 {
		return
	}
	d := minMs
	if maxMs > minMs {
		d = minMs + rand.Intn(maxMs-minMs+1)
	}
	if d <= 0 {
		return
	}
	select {
	case <-time.After(time.Duration(d) * time.Millisecond):
	case <-ctx.Done():
	}
}
