@if ($test->status === 'completed' && $test->total_requests !== null)
    @php
        $base = null;
        $judge = null;
        if (! $test->is_baseline) {
            $base = auth()->user()->stressTests()
                ->where('is_baseline', true)
                ->where('target_url', $test->target_url)
                ->where('method', $test->method)
                ->where('id', '!=', $test->id)
                ->first();
        }
        if ($base) {
            $judge = \App\Services\BaselineCheck::judge(
                \App\Services\BaselineCheck::metrics($base, \App\Services\JtlStats::forTest($base)),
                \App\Services\BaselineCheck::metrics($test, $st ?? null),
                \App\Services\BaselineCheck::sameConfig($base, $test)
            );
        }
        $num = fn ($v, $u) => $v === null ? '-' : rtrim(rtrim(number_format($v, 2, '.', ','), '0'), '.') . ' ' . $u;
    @endphp
    <section class="card" style="margin-top:24px;">
        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:10px;">
            <h2 class="h2" style="margin:0;">Baseline</h2>
            @if ($test->is_baseline)
                <span class="badge badge-running">Baseline</span>
            @endif
        </div>

        @if ($test->is_baseline)
            <p class="muted" style="margin:0 0 12px;">This test is the baseline for this target. Other completed tests on the same target are compared against it.</p>
            <form method="POST" action="{{ route('stress-tests.baseline.clear', $test) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-secondary">Remove baseline</button>
            </form>
        @elseif ($judge)
            @if ($judge['verdict'] === 'regression')
                <div class="status-note note-failed" style="margin:0 0 14px;"><strong>Possible regression.</strong> {{ implode('; ', $judge['reasons']) }}.</div>
            @elseif ($judge['verdict'] === 'ok')
                <div class="status-note note-completed" style="margin:0 0 14px;"><strong>Within tolerance</strong> of the baseline.</div>
            @else
                <div class="status-note note-pending" style="margin:0 0 14px;"><strong>Settings differ</strong> from the baseline test (users, duration, mode, stages, or similar), so the difference may not come from the target.</div>
            @endif
            <div class="table-wrap">
                <table class="table" style="margin-top:0;">
                    <thead><tr><th>Metric</th><th>Baseline #{{ $base->id }}</th><th>This test</th><th>Change</th></tr></thead>
                    <tbody>
                        @foreach ($judge['rows'] as $r)
                            <tr>
                                <td class="muted">{{ $r['label'] }}</td>
                                <td>{{ $num($r['base'], $r['unit']) }}</td>
                                <td>{{ $num($r['now'], $r['unit']) }}</td>
                                <td @if ($r['bad']) style="color:#B91C1C; font-weight:600;" @endif>{{ $r['delta'] === null ? '-' : (($r['delta'] > 0 ? '+' : '') . $r['delta'] . '%') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="muted" style="margin:10px 0 12px;">Regression means average or p95 more than {{ \App\Services\BaselineCheck::SLOWER_PCT }}% slower, throughput down more than {{ \App\Services\BaselineCheck::THROUGHPUT_DROP_PCT }}%, or error rate up more than {{ \App\Services\BaselineCheck::ERROR_POINTS }} point.</p>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a class="btn btn-secondary" href="{{ route('compare', ['a' => $base->id, 'b' => $test->id]) }}">Open full comparison</a>
                <form method="POST" action="{{ route('stress-tests.baseline', $test) }}" data-confirm="This test will replace the current baseline for this target." data-confirm-title="Replace baseline?" data-confirm-ok="Replace">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Make this the baseline</button>
                </form>
            </div>
        @else
            <p class="muted" style="margin:0 0 12px;">There is no baseline for this target yet. Mark a good result as the baseline, then compare later tests against it.</p>
            <form method="POST" action="{{ route('stress-tests.baseline', $test) }}">
                @csrf
                <button type="submit" class="btn">Set as baseline</button>
            </form>
        @endif
    </section>
@endif
