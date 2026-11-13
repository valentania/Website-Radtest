@extends('layouts.app')

@section('title', 'Dashboard - RADTEST')

@section('content')
    <style>
        .banner { background: linear-gradient(135deg, #3B82F6, #2563EB); color: #fff; border-radius: 14px; padding: 24px; }
        .banner-top { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; }
        .banner h1 { margin: 0; font-size: 22px; font-weight: 600; }
        .banner p { margin: 4px 0 0; font-size: 13px; opacity: 0.85; }
        .date-pill { background: rgba(255,255,255,0.2); padding: 6px 14px; border-radius: 8px; font-size: 12px; }
        .mini-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px; margin-top: 20px; }
        .mini { background: rgba(255,255,255,0.18); border-radius: 10px; padding: 14px; }
        .mini .l { font-size: 12px; opacity: 0.85; }
        .mini .v { font-size: 24px; font-weight: 600; margin-top: 6px; }
        .two-col { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 18px; margin-bottom: 24px; }
        .card-title { margin: 0 0 4px; font-size: 16px; font-weight: 600; }
        .card-sub { margin: 0 0 16px; font-size: 12px; color: var(--text-muted); }
        .donut-wrap { display: flex; align-items: center; gap: 24px; flex-wrap: wrap; justify-content: center; }
        .donut { width: 160px; height: 160px; border-radius: 50%; position: relative; background: var(--border); }
        .donut::after { content: ''; position: absolute; inset: 24px; background: #fff; border-radius: 50%; }
        .donut-center { position: absolute; inset: 0; z-index: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .donut-center strong { font-size: 24px; }
        .legend { list-style: none; padding: 0; margin: 0; font-size: 14px; }
        .legend li { display: flex; align-items: center; gap: 10px; padding: 5px 0; }
        .legend i { width: 12px; height: 12px; border-radius: 50%; display: inline-block; }
        .chart-empty { height: 200px; border: 1px dashed var(--border); border-radius: 10px; display: flex; align-items: center; justify-content: center; text-align: center; padding: 20px; color: var(--text-muted); font-size: 13px; }
        .section-top { display: flex; justify-content: space-between; align-items: center; }
        .qa-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .qa { display: block; border-radius: 12px; padding: 18px; text-decoration: none; color: var(--text); }
        .qa strong { display: block; font-size: 14px; }
        .qa span { font-size: 12px; opacity: 0.8; }
        .qa-blue { background: var(--primary); color: #fff; }
        .qa-green { background: #BBF7D0; }
        .qa-soon { background: var(--bg); border: 1px dashed var(--border); color: var(--text-muted); cursor: not-allowed; }
        @media (max-width: 1100px) { .two-col { grid-template-columns: 1fr; } }
    </style>

    {{-- Banner Welcome --}}
    <section class="banner">
        <div class="banner-top">
            <div>
                <h1>Welcome Back, {{ auth()->user()->name }}!</h1>
                <p>Here's your stress testing performance overview.</p>
            </div>
            <div class="date-pill">{{ now()->format('l, d M Y') }}</div>
        </div>

        <div class="mini-grid">
            <div class="mini"><div class="l">Test Today</div><div class="v">{{ $stats['today'] }}</div></div>
            <div class="mini"><div class="l">Running Test</div><div class="v">{{ $stats['running'] }}</div></div>
            <div class="mini">
                <div class="l">Request Today</div>
                <div class="v">{{ $stats['requests_today'] !== null ? number_format($stats['requests_today']) : '-' }}</div>
            </div>
            <div class="mini">
                <div class="l">Avg. Response Time</div>
                <div class="v">{{ $stats['avg_response_time'] !== null ? $stats['avg_response_time'] . ' ms' : '-' }}</div>
            </div>
        </div>
    </section>

    {{-- Kartu statistik --}}
    <section class="grid">
        <div class="card"><div class="stat-label">Total Tests</div><div class="stat-number">{{ $stats['total'] }}</div></div>
        <div class="card"><div class="stat-label">Running Tests</div><div class="stat-number">{{ $stats['running'] }}</div></div>
        <div class="card">
            <div class="stat-label">Success Rate</div>
            <div class="stat-number">{{ $stats['success_rate'] !== null ? $stats['success_rate'] . '%' : '-' }}</div>
        </div>
        <div class="card">
            <div class="stat-label">Failed Rate</div>
            <div class="stat-number">{{ $stats['failed_rate'] !== null ? $stats['failed_rate'] . '%' : '-' }}</div>
        </div>
        <div class="card">
            <div class="stat-label">Avg Response Time</div>
            <div class="stat-number">{{ $stats['avg_response_time'] !== null ? $stats['avg_response_time'] . ' ms' : '-' }}</div>
        </div>
    </section>

    {{-- Grafik + donut --}}
    <section class="two-col">
        <div class="card">
            <h2 class="card-title">Response Time &amp; Throughput</h2>
            <p class="card-sub">Performance metrics from your stress tests</p>
            @if (! empty($dashSeries) && $dashTest)
            <p class="muted" style="margin:-8px 0 10px;">Dari test terakhir yang selesai: <a href="{{ route('stress-tests.show', $dashTest) }}" style="color:var(--primary); text-decoration:none; font-weight:600;">{{ $dashTest->name }}</a></p>
            <div style="height:260px;"><canvas id="dash-chart"></canvas></div>
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
            <script>
                const ds = @json($dashSeries);
                new Chart(document.getElementById('dash-chart'), {
                    type: 'line',
                    data: {
                        labels: ds.labels,
                        datasets: [
                            { label: 'Avg response (ms)', data: ds.avg, borderColor: '#3B82F6', backgroundColor: '#3B82F622', fill: true, tension: 0.3, pointRadius: 0, yAxisID: 'y' },
                            { label: 'Throughput (req/s)', data: ds.throughput, borderColor: '#22C55E', tension: 0.3, pointRadius: 0, yAxisID: 'y1' }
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
            </script>
            @else
            <div class="chart-empty">Grafik akan muncul setelah ada test yang selesai dijalankan.</div>
            @endif

        </div>

        <div class="card">
            <h2 class="card-title">Test Status</h2>
            <p class="card-sub">Jumlah test per status</p>

            @if ($donut)
                <div class="donut-wrap">
                    <div class="donut" style="background: conic-gradient({{ $donut }});">
                        <div class="donut-center">
                            <strong>{{ $stats['total'] }}</strong>
                            <span class="muted">Total Tests</span>
                        </div>
                    </div>
                    <ul class="legend">
                        @foreach ($statusCounts as $status => $info)
                            <li><i style="background: {{ $info['color'] }};"></i>{{ ucfirst($status) }} ({{ $info['count'] }})</li>
                        @endforeach
                    </ul>
                </div>
            @else
                <div class="chart-empty">Belum ada data test.</div>
            @endif
        </div>
    </section>

    {{-- Performance Insight --}}
    <section class="card" style="margin-bottom:24px;">
        <h2 class="card-title">Performance Insight</h2>
        <p class="card-sub">Key metrics from your stress testing activities</p>

        <style>
            .insight-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; }
            .insight { border: 1px solid var(--border); border-radius: 12px; padding: 16px; }
            .insight .l { font-size: 12px; color: var(--text-muted); }
            .insight .v { font-size: 22px; font-weight: 600; margin-top: 6px; }
            .insight .s { font-size: 12px; color: var(--text-muted); margin-top: 4px; }
            .insight .s a { color: var(--primary); text-decoration: none; }
        </style>

        <div class="insight-grid">
            <div class="insight">
                <div class="l">Peak Throughput</div>
                <div class="v">{{ $insight['peak'] ? number_format($insight['peak']['value'], 2) . ' req/s' : '-' }}</div>
                <div class="s">
                    @if ($insight['peak'])
                        <a href="{{ route('stress-tests.show', $insight['peak']['test']) }}">{{ $insight['peak']['test']->name }}</a>
                    @else
                        Belum ada hasil
                    @endif
                </div>
            </div>

            <div class="insight">
                <div class="l">Slowest Response</div>
                <div class="v">{{ $insight['slowest'] ? number_format($insight['slowest']['value'], 0) . ' ms' : '-' }}</div>
                <div class="s">
                    @if ($insight['slowest'])
                        <a href="{{ route('stress-tests.show', $insight['slowest']['test']) }}">{{ $insight['slowest']['test']->name }}</a>
                    @else
                        Belum ada hasil
                    @endif
                </div>
            </div>

            <div class="insight">
                <div class="l">Average Throughput</div>
                <div class="v">{{ $insight['avg_throughput'] ? number_format($insight['avg_throughput']['value'], 2) . ' req/s' : '-' }}</div>
                <div class="s">{{ $insight['avg_throughput'] ? 'Dari ' . $insight['avg_throughput']['count'] . ' test' : 'Belum ada hasil' }}</div>
            </div>

            <div class="insight">
                <div class="l">Max Concurrent Users</div>
                <div class="v">{{ $insight['max_users'] ? number_format($insight['max_users']['value']) . ' users' : '-' }}</div>
                <div class="s">
                    @if ($insight['max_users'])
                        <a href="{{ route('stress-tests.show', $insight['max_users']['test']) }}">{{ $insight['max_users']['test']->name }}</a>
                    @else
                        Belum ada hasil
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Recent Stress Test --}}
    <section class="card" id="history" style="margin-bottom:24px;">
        <div class="section-top">
            <h2 class="card-title" style="margin:0;">Recent Stress Test</h2>
        </div>

        @if ($recentTests->isEmpty())
            <div class="empty">
                <p style="margin:0 0 14px;">Belum ada stress test. Buat konfigurasi pertamamu.</p>
                <a class="btn" href="{{ route('stress-tests.create') }}">+ New Stress Test</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Test Name</th>
                            <th>Target</th>
                            <th>Users</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Started At</th>
                            <th>Avg Response</th>
                            <th>Throughput</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentTests as $test)
                            <tr>
                                <td><strong>{{ $test->name }}</strong></td>
                                <td>{{ $test->target_url }}</td>
                                <td>{{ $test->virtual_users }}</td>
                                <td>{{ $test->duration_seconds }} s</td>
                                <td><span class="badge badge-{{ $test->status }}">{{ ucfirst($test->status) }}</span></td>
                                <td class="muted">{{ $test->started_at ? $test->started_at->format('Y-m-d H:i') : '-' }}</td>
                                <td>{{ $test->avg_response_time_ms !== null ? $test->avg_response_time_ms . ' ms' : '-' }}</td>
                                <td>{{ $test->throughput !== null ? $test->throughput . ' req/s' : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @include('partials.dashboard-activity')

    {{-- Quick Actions --}}
    <section class="card">
        <h2 class="card-title">Quick Actions</h2>
        <p class="card-sub">Pintasan ke fitur utama</p>
        <div class="qa-grid">
            <a class="qa qa-blue" href="{{ route('stress-tests.create') }}">
                <strong>New Stress Test</strong><span>Create a new JMeter test</span>
            </a>
            <a class="qa qa-green" href="#history">
                <strong>View History</strong><span>See previous test runs</span>
            </a>
            <a class="qa" style="background:#FECACA;" href="{{ route('reports') }}"><strong>Generate Report</strong><span>Create performance report</span></a>
            <a class="qa" style="background:#E9D5FF;" href="{{ route('settings') }}"><strong>Settings</strong><span>Configure RADTEST</span></a>
        </div>
    </section>
@endsection
