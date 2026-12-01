@extends('layouts.app')

@section('title', 'Compare Tests - RADTEST')

@section('content')
    @php
        $fmt = fn ($v, $u = '') => $v === null ? '-' : ((is_numeric($v) ? rtrim(rtrim(number_format((float) $v, 2, '.', ','), '0'), '.') : $v) . ($u !== '' ? ' ' . $u : ''));
        $label = fn ($t) => '#' . $t->id . ' ' . $t->name . ($t->completed_at ? ' (' . $t->completed_at->format('d M H:i') . ')' : '');
        $ready = $a && $b && $a->id !== $b->id;
    @endphp

    <h1 class="page-title">Compare Tests</h1>
    <p class="page-subtitle">Pick two finished tests to see them side by side.</p>

    <form method="GET" action="{{ route('compare') }}" class="card" style="margin-top:24px;">
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:0 18px;">
            <label>Test A (baseline)
                <select name="a">
                    <option value="">Select a test</option>
                    @foreach ($tests as $t)
                        <option value="{{ $t->id }}" @selected($a && $a->id === $t->id)>{{ $label($t) }}</option>
                    @endforeach
                </select>
            </label>
            <label>Test B (compared)
                <select name="b">
                    <option value="">Select a test</option>
                    @foreach ($tests as $t)
                        <option value="{{ $t->id }}" @selected($b && $b->id === $t->id)>{{ $label($t) }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <button type="submit" class="btn">Compare</button>
    </form>

    @if ($tests->count() < 2)
        <section class="card" style="margin-top:24px;"><div class="empty">You need at least two completed or stopped tests to compare.</div></section>
    @elseif ($a && $b && $a->id === $b->id)
        <section class="card" style="margin-top:24px;"><div class="empty">Pick two different tests.</div></section>
    @elseif ($ready)
        @php
            $thA = \App\Services\Thresholds::evaluate($a, $sa);
            $thB = \App\Services\Thresholds::evaluate($b, $sb);
            $typeOf = fn ($t) => $t->test_type ? ucfirst($t->test_type) : 'Fixed';
            $cfg = [
                ['Target', $a->target_url, $b->target_url, true],
                ['Method', $a->method, $b->method, true],
                ['Load profile', $typeOf($a), $typeOf($b), true],
                ['Peak users', $a->virtual_users, $b->virtual_users, true],
                ['Ramp-up', $a->ramp_up_seconds . ' s', $b->ramp_up_seconds . ' s', true],
                ['Duration', $a->duration_seconds . ' s', $b->duration_seconds . ' s', true],
                ['Request rate', $a->request_rate ? $a->request_rate . ' req/s' : 'No limit', $b->request_rate ? $b->request_rate . ' req/s' : 'No limit', true],
                ['Status', ucfirst($a->status), ucfirst($b->status), false],
                ['Thresholds', $thA ? ($thA['passed'] ? 'PASSED' : 'FAILED') : '-', $thB ? ($thB['passed'] ? 'PASSED' : 'FAILED') : '-', false],
            ];
            $differs = collect($cfg)->filter(fn ($r) => $r[3] && (string) $r[1] !== (string) $r[2])->count();
            $metrics = [
                ['Total requests', $a->total_requests, $b->total_requests, '', null],
                ['Successful', $a->successful_requests, $b->successful_requests, '', 'high'],
                ['Failed', $a->failed_requests, $b->failed_requests, '', 'low'],
                ['Average response', $a->avg_response_time_ms, $b->avg_response_time_ms, 'ms', 'low'],
                ['Min response', $sa['min'] ?? null, $sb['min'] ?? null, 'ms', 'low'],
                ['p50', $sa['p'][50] ?? null, $sb['p'][50] ?? null, 'ms', 'low'],
                ['p90', $sa['p'][90] ?? null, $sb['p'][90] ?? null, 'ms', 'low'],
                ['p95', $sa['p'][95] ?? null, $sb['p'][95] ?? null, 'ms', 'low'],
                ['p99', $sa['p'][99] ?? null, $sb['p'][99] ?? null, 'ms', 'low'],
                ['Max response', $a->max_response_time_ms, $b->max_response_time_ms, 'ms', 'low'],
                ['Throughput', $a->throughput, $b->throughput, 'req/s', 'high'],
                ['Error rate', $a->error_rate, $b->error_rate, '%', 'low'],
            ];
        @endphp

        @if ($differs > 0)
            <div class="status-note note-pending" style="margin:22px 0 0;">
                <strong>These tests used different settings ({{ $differs }} differences below).</strong>
                Differences in results may come from the settings, not from the target. Both also ran on the same machine as the target, so CPU contention affects the numbers.
            </div>
        @endif

        <section class="card" style="margin-top:24px;">
            <h2 class="h2">Configuration</h2>
            <div class="table-wrap">
                <table class="table" style="margin-top:0;">
                    <thead><tr><th>Setting</th><th>A: {{ $a->name }}</th><th>B: {{ $b->name }}</th></tr></thead>
                    <tbody>
                        @foreach ($cfg as [$l, $va, $vb, $cmp])
                            <tr>
                                <td class="muted">{{ $l }}</td>
                                <td>{{ $va }}</td>
                                <td @if ($cmp && (string) $va !== (string) $vb) style="background:#FEF3C7;" @endif>{{ $vb }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card" style="margin-top:24px;">
            <h2 class="h2">Results</h2>
            <div class="table-wrap">
                <table class="table" style="margin-top:0;">
                    <thead><tr><th>Metric</th><th>A</th><th>B</th><th>Change (B vs A)</th></tr></thead>
                    <tbody>
                        @foreach ($metrics as [$l, $va, $vb, $unit, $better])
                            @php
                                $d = null;
                                if (is_numeric($va) && is_numeric($vb)) {
                                    $fa = (float) $va;
                                    $fb = (float) $vb;
                                    $d = $fa == 0.0 ? ($fb == 0.0 ? 0.0 : null) : round(($fb - $fa) / $fa * 100, 1);
                                }
                                $color = '';
                                if ($d !== null && $d != 0.0 && $better) {
                                    $good = $better === 'low' ? $d < 0 : $d > 0;
                                    $color = $good ? '#15803D' : '#B91C1C';
                                }
                            @endphp
                            <tr>
                                <td class="muted">{{ $l }}</td>
                                <td>{{ $fmt($va, $unit) }}</td>
                                <td>{{ $fmt($vb, $unit) }}</td>
                                <td @if ($color) style="color:{{ $color }}; font-weight:600;" @endif>{{ $d === null ? '-' : (($d > 0 ? '+' : '') . $d . '%') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="muted" style="margin-top:10px;">Green means better, red means worse. Total requests has no colour because it depends on the settings.</p>
        </section>

        <div style="margin-top:16px; display:flex; gap:10px;">
            <a class="btn btn-secondary" href="{{ route('stress-tests.show', $a) }}">Open A</a>
            <a class="btn btn-secondary" href="{{ route('stress-tests.show', $b) }}">Open B</a>
        </div>
    @endif
@endsection
