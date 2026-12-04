@if (($test->mode ?? 'vu') === 'rate' && empty($test->stages) && $test->total_requests !== null)
    @php
        $pf = storage_path('app/jmeter/test-' . (int) $test->id . '/progress.json');
        $pj = is_file($pf) ? json_decode((string) @file_get_contents($pf), true) : null;
        $dropped = is_array($pj) ? (int) ($pj['dropped'] ?? 0) : null;
    @endphp
    <section class="card" style="margin-top:24px; border-color: {{ $dropped ? '#FDE68A' : 'var(--border)' }};">
        <h2 class="h2" style="margin-bottom:8px;">Arrival-Rate Mode</h2>
        <div class="muted">Target {{ $test->request_rate }} req/s, up to {{ $test->virtual_users }} simultaneous requests.</div>
        @if ($dropped === null)
            <div class="muted" style="margin-top:6px;">Dropped-request data is not available for this test.</div>
        @elseif ($dropped > 0)
            <div class="status-note note-pending" style="margin:12px 0 0;">
                <strong>Target not fully reached.</strong> {{ number_format($dropped) }} requests ({{ round($dropped / max(1, $test->total_requests + $dropped) * 100, 1) }}% of those scheduled) could not be sent because the simultaneous-request limit was full. The real rate is lower than the target. Raise Virtual Users, or the target is answering slower than this rate needs.
            </div>
        @else
            <div class="muted" style="margin-top:6px;">All scheduled requests were sent.</div>
        @endif
    </section>
@endif
