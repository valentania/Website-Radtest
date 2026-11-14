@php
    $ranges = [
        '24h' => ['Last 24 Hours', now()->subDay()],
        '7d' => ['Last 7 Days', now()->subDays(7)],
        '30d' => ['Last 30 Days', now()->subDays(30)],
    ];
    $range = array_key_exists(request('range'), $ranges) ? request('range') : '7d';
    $since = $ranges[$range][1];

    $candidates = $tests->where('status', 'completed')
        ->filter(fn ($t) => $t->completed_at && $t->completed_at->gte($since))
        ->sortByDesc('completed_at')->values();

    $chosen = $candidates->firstWhere('id', (int) request('test')) ?? $candidates->first();

    $series = null;
    if ($chosen) {
        try {
            $series = \App\Services\JtlTimeSeries::fromFile(
                storage_path('app/jmeter/test-' . (int) $chosen->id . '/result.jtl')
            );
        } catch (\Throwable $e) {
            $series = null;
        }
    }
@endphp
<style>
    .rng { display: flex; gap: 6px; flex-wrap: wrap; }
    .rng a { padding: 6px 12px; border-radius: 8px; font-size: 12px; text-decoration: none; color: var(--text-muted); border: 1px solid var(--border); background: var(--card); }
    .rng a:hover { border-color: var(--primary); color: var(--primary); }
    .rng a.on { background: var(--primary); border-color: var(--primary); color: #fff; }
    .pick select { width: auto; margin: 0; padding: 6px 10px; font-size: 12px; }
</style>
<div class="card" id="chart">
    <div class="section-top" style="flex-wrap:wrap; gap:10px; align-items:flex-start;">
        <div>
            <h2 class="card-title">Response Time &amp; Throughput</h2>
            <p class="card-sub">Performance metrics from your stress tests</p>
        </div>
        <div class="rng">
            @foreach ($ranges as $key => [$label])
                <a href="{{ route('dashboard', ['range' => $key]) }}#chart" class="{{ $range === $key ? 'on' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    @if (! $chosen)
        <div class="chart-empty">Belum ada test selesai pada periode ini.</div>
    @elseif (empty($series))
        <div class="chart-empty">File hasil untuk test "{{ $chosen->name }}" tidak ditemukan.</div>
    @else
        <form method="GET" action="{{ route('dashboard') }}#chart" class="pick" style="margin:0 0 10px; display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <input type="hidden" name="range" value="{{ $range }}">
            <span class="muted">Test:</span>
            <select name="test" onchange="this.form.submit()">
                @foreach ($candidates as $c)
                    <option value="{{ $c->id }}" @selected($c->id === $chosen->id)>{{ $c->name }} ({{ $c->completed_at->format('d M H:i') }})</option>
                @endforeach
            </select>
            <a href="{{ route('stress-tests.show', $chosen) }}" style="color:var(--primary); text-decoration:none; font-size:12px;">Lihat detail</a>
        </form>
        <div style="height:260px;"><canvas id="dash-chart"></canvas></div>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            (function () {
                var s = @json($series);
                new Chart(document.getElementById('dash-chart'), {
                    type: 'line',
                    data: {
                        labels: s.labels,
                        datasets: [
                            { label: 'Avg response (ms)', data: s.avg, borderColor: '#3B82F6', backgroundColor: '#3B82F622', fill: true, tension: 0.3, pointRadius: 0, yAxisID: 'y' },
                            { label: 'Throughput (req/s)', data: s.throughput, borderColor: '#22C55E', tension: 0.3, pointRadius: 0, yAxisID: 'y1' }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { title: { display: true, text: 'Detik sejak test dimulai' } },
                            y: { beginAtZero: true, position: 'left', title: { display: true, text: 'ms' } },
                            y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'req/s' } }
                        }
                    }
                });
            })();
        </script>
    @endif
</div>
