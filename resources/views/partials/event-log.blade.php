@php $events = \App\Services\EventLog::read($test, 100); @endphp
@if (! empty($events) && $test->status !== 'running')
<section class="card" style="margin-top:24px;">
    <h2 class="h2">Event Log</h2>
    <div style="max-height:260px; overflow:auto; font-size:13px;">
        @foreach ($events as $e)
            <div style="display:flex; gap:12px; padding:6px 0; border-bottom:1px solid var(--border);">
                <span class="muted" style="width:56px; flex-shrink:0;">{{ sprintf('%02d:%02d', intdiv($e['t'], 60), $e['t'] % 60) }}</span>
                <span>{{ $e['m'] }}</span>
            </div>
        @endforeach
    </div>
    <p class="muted" style="margin:10px 0 0;">Stage changes, the end of warm-up, and failed requests per second. At most 300 entries are kept.</p>
</section>
@endif
