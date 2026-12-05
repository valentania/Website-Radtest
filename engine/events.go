package main

import (
	"fmt"
	"os"
	"sort"
	"strings"
)

type evLog struct {
	f        *os.File
	lines    int
	codes    map[string]int
	stageIdx int
	warmDone bool
}

func newEvLog(path string) *evLog {
	if path == "" {
		return nil
	}
	f, err := os.Create(path)
	if err != nil {
		return nil
	}
	return &evLog{f: f, codes: map[string]int{}, stageIdx: -1}
}

func (e *evLog) add(el int, msg string, force bool) {
	if e == nil || (e.lines >= 300 && !force) {
		return
	}
	fmt.Fprintf(e.f, "%d\t%s\n", el, msg)
	e.lines++
}

func (e *evLog) count(r row) {
	if e == nil || r.ok {
		return
	}
	e.codes[r.code]++
}

func stageIndex(stages []stage, t float64) int {
	acc := 0.0
	for i, s := range stages {
		acc += float64(s.dur)
		if t < acc {
			return i
		}
	}
	return len(stages) - 1
}

func (e *evLog) tick(el, warm int, stages []stage) {
	if e == nil {
		return
	}
	if warm > 0 && !e.warmDone && el >= warm {
		e.warmDone = true
		e.add(el, "Warm-up finished, measuring started", false)
	}
	if len(stages) > 0 {
		if i := stageIndex(stages, float64(el)); i != e.stageIdx {
			e.stageIdx = i
			prev := 0
			if i > 0 {
				prev = stages[i-1].target
			}
			e.add(el, fmt.Sprintf("Stage %d of %d started: %d to %d users", i+1, len(stages), prev, stages[i].target), false)
		}
	}
	if len(e.codes) > 0 {
		keys := make([]string, 0, len(e.codes))
		for k := range e.codes {
			keys = append(keys, k)
		}
		sort.Strings(keys)
		parts := make([]string, 0, len(keys))
		for _, k := range keys {
			parts = append(parts, fmt.Sprintf("%s x%d", k, e.codes[k]))
		}
		e.add(el, "Failed requests in the last second: "+strings.Join(parts, ", "), false)
		e.codes = map[string]int{}
	}
}

func (e *evLog) close(el int) {
	if e == nil {
		return
	}
	e.add(el, "Test finished", true)
	e.f.Close()
}
