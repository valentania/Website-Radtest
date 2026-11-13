@php
    $labels = [
        'completed' => ['Test Completed', '#22C55E'],
        'failed' => ['Test Failed', '#EF4444'],
        'stopped' => ['Test Stopped', '#94A3B8'],
        'running' => ['Test Started', '#3B82F6'],
        'pending' => ['Configuration Created', '#F59E0B'],
    ];

    $activity = $tests->map(function ($t) use ($labels) {
        [$title, $color] = $labels[$t->status] ?? ['Updated', '#94A3B8'];
        $time = match ($t->status) {
            'completed', 'failed', 'stopped' => $t->completed_at ?? $t->updated_at,
            'running' => $t->started_at ?? $t->updated_at,
            default => $t->created_at,
        };
        return ['title' => $title, 'color' => $color, 'test' => $t, 'time' => $time];
    })->sortByDesc('time')->take(6)->values();

    $recentReports = $tests->whereIn('status', ['completed', 'stopped'])
        ->whereNotNull('total_requests')->take(3)->values();
@endphp

<section class="two-col" style="margin-top:24px;">
    <div class="card">
        <div class="section-top">
            <h2 class="card-title" style="margin:0;">Recent Report</h2>
            <a href="{{ route('reports') }}" style="color:var(--primary); text-decoration:none; font-size:13px;">View All</a>
        </div>
        @if ($recentReports->isEmpty())
            <div class="chart-empty" style="margin-top:14px; height:140px;">Belum ada test yang selesai atau dihentikan.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Test Name</th><th>Date</th><th>Status</th><th>Avg Resp</th><th>Action</th></tr></thead>
                    <tbody>
                        @foreach ($recentReports as $r)
                            <tr>
                                <td><strong>{{ $r->name }}</strong></td>
                                <td class="muted">{{ $r->completed_at ? $r->completed_at->format('d M Y, H:i') : '-' }}</td>
                                <td><span class="badge badge-{{ $r->status }}">{{ ucfirst($r->status) }}</span></td>
                                <td>{{ $r->avg_response_time_ms !== null ? $r->avg_response_time_ms . ' ms' : '-' }}</td>
                                <td><a class="btn btn-secondary" style="padding:6px 12px; font-size:13px;" href="{{ route('stress-tests.show', $r) }}">View</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <h2 class="card-title">Live Activity</h2>
        <p class="card-sub">Aktivitas terbaru dari test-mu</p>
        @if ($activity->isEmpty())
            <div class="chart-empty" style="height:140px;">Belum ada aktivitas.</div>
        @else
            @foreach ($activity as $a)
                <a href="{{ route('stress-tests.show', $a['test']) }}" style="display:flex; gap:12px; padding:10px 0; border-bottom:1px solid var(--border); text-decoration:none; color:var(--text);">
                    <i style="width:10px; height:10px; border-radius:50%; background:{{ $a['color'] }}; margin-top:6px; flex-shrink:0;"></i>
                    <div style="flex:1; min-width:0;">
                        <strong style="display:block; font-size:14px; font-weight:500;">{{ $a['title'] }}</strong>
                        <span class="muted" style="display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $a['test']->name }}</span>
                    </div>
                    <span class="muted" style="white-space:nowrap;">{{ $a['time'] ? $a['time']->diffForHumans() : '' }}</span>
                </a>
            @endforeach
        @endif
    </div>
</section>
