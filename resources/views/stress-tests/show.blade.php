@extends('layouts.app')

@section('title', $test->name . ' - RADTEST')

@section('content')
    <style>
        .head-row { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; }
        .title-line { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .back { font-size: 13px; color: var(--text-muted); text-decoration: none; }
        .back:hover { color: var(--primary); }
        .status-note { margin: 22px 0; padding: 16px 18px; border-radius: 12px; font-size: 14px; border: 1px solid; }
        .note-pending   { background: #FEF3C7; border-color: #FDE68A; color: #92400E; }
        .note-running   { background: var(--primary-light); border-color: #BFDBFE; color: #1D4ED8; }
        .note-completed { background: #DCFCE7; border-color: #BBF7D0; color: #15803D; }
        .note-failed    { background: #FEE2E2; border-color: #FECACA; color: #B91C1C; }
        .note-stopped   { background: #F1F5F9; border-color: var(--border); color: var(--text-muted); }
        .flash-error { margin: 18px 0 0; padding: 14px 16px; border-radius: 10px; font-size: 14px; background: #FEE2E2; border: 1px solid #FECACA; color: #B91C1C; }
        .result-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 16px; }
        .cfg-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 18px 24px; }
        .cfg-item .k { font-size: 12px; color: var(--text-muted); }
        .cfg-item .v { font-size: 15px; font-weight: 500; margin-top: 4px; word-break: break-all; }
        .cfg-item pre { margin: 4px 0 0; padding: 10px; background: var(--bg); border-radius: 8px; font-size: 12px; white-space: pre-wrap; word-break: break-all; max-height: 180px; overflow: auto; }
        .section-gap { margin-top: 24px; }
        .h2 { margin: 0 0 16px; font-size: 16px; font-weight: 600; }
        .chart-empty { height: 160px; border: 1px dashed var(--border); border-radius: 10px; display: flex; align-items: center; justify-content: center; text-align: center; padding: 20px; color: var(--text-muted); font-size: 13px; }
        .two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .btn-danger { background: var(--error); }
        .btn-danger:hover { background: #DC2626; }
        @media (max-width: 900px) { .two { grid-template-columns: 1fr; } }
    </style>

    <a class="back" href="{{ route('history') }}">&larr; Back to History</a>

    <div class="head-row" style="margin-top:10px;">
        <div>
            <div class="title-line">
                <h1 class="page-title">{{ $test->name }}</h1>
                <span class="badge badge-{{ $test->status }}">{{ ucfirst($test->status) }}</span>
            </div>
            <p class="page-subtitle">Created {{ $test->created_at->format('d M Y, H:i') }}</p>
        </div>

        <div style="display:flex; gap:10px;">
            @include('partials.clone-button')
            @if ($test->status === 'running')
                <form method="POST" action="{{ route('stress-tests.stop', $test) }}" data-confirm="Test akan dihentikan sekarang. Hasil parsial sampai saat ini tetap disimpan." data-confirm-title="Stop test?" data-confirm-ok="Stop Test">
                    @csrf
                    <button type="submit" class="btn btn-danger">Stop Test</button>
                </form>
            @else
                <form method="POST" action="{{ route('stress-tests.run', $test) }}" @if (\App\Http\Controllers\GeneralSettingsController::confirmRun(auth()->user())) data-confirm="The test will run against the target shown. Make sure you have permission to test this target." data-confirm-title="Run test?" data-confirm-ok="Run Test" @endif>
                    @csrf
                    <button type="submit" class="btn">{{ $test->status === 'pending' ? 'Run Test' : 'Run Again' }}</button>
                </form>
            @endif

            @if ($test->status !== 'running')
                <form method="POST" action="{{ route('stress-tests.destroy', $test) }}" data-confirm="The test and its result files will be permanently deleted and cannot be restored." data-confirm-title="Delete test?" data-confirm-ok="Delete">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-secondary" style="color:var(--error);">Delete</button>
                </form>
            @endif
        </div>
    </div>

    @if (session('error'))
        <div class="flash-error">{{ session('error') }}</div>
    @endif

    @switch($test->status)
        @case('pending')
            <div class="status-note note-pending">This test is only a configuration and <strong>has not been run yet</strong>. Click Run Test to start.</div>
            @break
        @case('running')
            <div class="status-note note-running">
                <strong>Test sedang berjalan.</strong>
                Dimulai {{ $test->started_at ? $test->started_at->format('H:i:s') : '-' }}.
                This page refreshes every 3 seconds. If nothing changes for a long time, make sure the queue worker is running.
            </div>
            @break
        @case('completed')
            <div class="status-note note-completed">Test completed{{ $test->completed_at ? ' on ' . $test->completed_at->format('d M Y, H:i:s') : '' }}.</div>
            @break
        @case('failed')
            <div class="status-note note-failed">
                <strong>Test gagal.</strong>
                {{ $test->error_message ?: 'Tidak ada pesan error yang tersimpan.' }}
            </div>
            @break
        @case('stopped')
            <div class="status-note note-stopped">Test was stopped before finishing.{{ $test->total_requests !== null ? ' Results below only include requests up to the stop.' : '' }}</div>
            @break
    @endswitch

    @if ($test->status === 'running')
        @include('partials.live-progress')
        @include('partials.resource-monitor')
    @endif

    <section class="card">
        <h2 class="h2">Test Result</h2>
        @include('partials.export-buttons')
        <div class="result-grid">
            <div><div class="stat-label">Total Requests</div><div class="stat-number">{{ $test->total_requests !== null ? number_format($test->total_requests) : '-' }}</div></div>
            <div><div class="stat-label">Successful</div><div class="stat-number">{{ $test->successful_requests !== null ? number_format($test->successful_requests) : '-' }}</div></div>
            <div><div class="stat-label">Failed</div><div class="stat-number">{{ $test->failed_requests !== null ? number_format($test->failed_requests) : '-' }}</div></div>
            <div><div class="stat-label">Avg Response</div><div class="stat-number">{{ $test->avg_response_time_ms !== null ? $test->avg_response_time_ms . ' ms' : '-' }}</div></div>
            <div><div class="stat-label">Max Response</div><div class="stat-number">{{ $test->max_response_time_ms !== null ? $test->max_response_time_ms . ' ms' : '-' }}</div></div>
            <div><div class="stat-label">Throughput</div><div class="stat-number">{{ $test->throughput !== null ? $test->throughput . ' req/s' : '-' }}</div></div>
            <div><div class="stat-label">Error Rate</div><div class="stat-number">{{ $test->error_rate !== null ? $test->error_rate . '%' : '-' }}</div></div>
        </div>
    </section>

    @include('partials.test-stats')

@if (!empty($targetSeries))
    @foreach ($targetSeries as $index => $target)
        <section class="section-gap">
            <h2 class="h2">
                Target {{ $index + 1 }}:
                {{ $target['url'] }}
                ({{ $target['method'] }})
            </h2>

            @if (!empty($target['series']))
                <div class="two">
                    <div class="card">
                        <h2 class="h2">Response Time (ms)</h2>
                        <div style="height:260px;">
                            <canvas id="chart-rt-{{ $index }}"></canvas>
                        </div>
                    </div>

                    <div class="card">
                        <h2 class="h2">Throughput (req/s)</h2>
                        <div style="height:260px;">
                            <canvas id="chart-tp-{{ $index }}"></canvas>
                        </div>
                    </div>
                </div>

                <p class="muted" style="margin-top:10px;">
                    Each point is the average of
                    {{ $target['series']['bucket'] }} seconds.
                </p>
            @else
                <div class="chart-empty">
                    No chart data available for this target.
                </div>
            @endif
        </section>
    @endforeach

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        const targetSeries = @json($targetSeries);

        function makeTargetChart(id, label, data, labels, color, yTitle) {
            const canvas = document.getElementById(id);
            if (!canvas) return;

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: label,
                        data: data,
                        borderColor: color,
                        backgroundColor: color + '22',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 0,
                        spanGaps: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Detik sejak test dimulai'
                            }
                        },
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: yTitle
                            }
                        }
                    }
                }
            });
        }

        targetSeries.forEach((target, index) => {
            if (!target.series) return;

            makeTargetChart(
                `chart-rt-${index}`,
                'Avg response time',
                target.series.avg,
                target.series.labels,
                '#3B82F6',
                'ms'
            );

            makeTargetChart(
                `chart-tp-${index}`,
                'Throughput',
                target.series.throughput,
                target.series.labels,
                '#22C55E',
                'req/s'
            );
        });
    </script>

@elseif (!empty($series))
    <section class="two section-gap">
        <div class="card">
            <h2 class="h2">Response Time (ms)</h2>
            <div style="height:260px;">
                <canvas id="chart-rt"></canvas>
            </div>
        </div>

        <div class="card">
            <h2 class="h2">Throughput (req/s)</h2>
            <div style="height:260px;">
                <canvas id="chart-tp"></canvas>
            </div>
        </div>
    </section>

    <p class="muted" style="margin-top:10px;">
        Each point is the average of {{ $series['bucket'] }} seconds,
        calculated from the engine result file (result.jtl).
    </p>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        const series = @json($series);

        function makeChart(id, label, data, color, yTitle) {
            new Chart(document.getElementById(id), {
                type: 'line',
                data: {
                    labels: series.labels,
                    datasets: [{
                        label: label,
                        data: data,
                        borderColor: color,
                        backgroundColor: color + '22',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 0,
                        spanGaps: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Detik sejak test dimulai'
                            }
                        },
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: yTitle
                            }
                        }
                    }
                }
            });
        }

        makeChart('chart-rt', 'Avg response time', series.avg, '#3B82F6', 'ms');
        makeChart('chart-tp', 'Throughput', series.throughput, '#22C55E', 'req/s');
    </script>

@else
    <section class="two section-gap">
        <div class="card">
            <h2 class="h2">Response Time</h2>
            <div class="chart-empty">
                The chart appears after a test completes or is stopped and has results.
            </div>
        </div>
        <div class="card">
            <h2 class="h2">Throughput</h2>
            <div class="chart-empty">
                The chart appears after a test completes or is stopped and has results.
            </div>
        </div>
    </section>
@endif
    <section class="card section-gap">
        <h2 class="h2">Test Configuration</h2>
        <div class="cfg-grid">
            <div class="cfg-item"><div class="k">Target URL</div><div class="v">{{ $test->target_url }}</div></div>
            <div class="cfg-item"><div class="k">HTTP Method</div><div class="v">{{ $test->method }}</div></div>
            <div class="cfg-item"><div class="k">Virtual Users</div><div class="v">{{ $test->virtual_users }}</div></div>
            <div class="cfg-item"><div class="k">Ramp-up</div><div class="v">{{ $test->ramp_up_seconds }} s</div></div>
            <div class="cfg-item"><div class="k">Duration</div><div class="v">{{ $test->duration_seconds }} s</div></div>
            <div class="cfg-item"><div class="k">Think Time</div><div class="v">{{ $test->think_max_ms ? $test->think_min_ms . " - " . $test->think_max_ms . " ms" : "None" }}</div></div>
            <div class="cfg-item"><div class="k">Warm-up</div><div class="v">{{ $test->warmup_seconds ? $test->warmup_seconds . " s (not counted)" : "None" }}</div></div>
            <div class="cfg-item"><div class="k">Request Rate</div><div class="v">{{ $test->request_rate ? $test->request_rate . ' req/s' : 'No limit' }}</div></div>
            <div class="cfg-item"><div class="k">Started At</div><div class="v">{{ $test->started_at ? $test->started_at->format('d M Y, H:i:s') : '-' }}</div></div>
            <div class="cfg-item"><div class="k">Completed At</div><div class="v">{{ $test->completed_at ? $test->completed_at->format('d M Y, H:i:s') : '-' }}</div></div>

            <div class="cfg-item">
                <div class="k">Parameters</div>
                @if (! empty($test->request_params))
                    <pre>@foreach ($test->request_params as $p){{ $p['name'] }}={{ $p['value'] }}
@endforeach</pre>
                @else
                    <div class="v">-</div>
                @endif
            </div>

            <div class="cfg-item">
                <div class="k">Request Body{{ $test->body_type ? ' (' . strtoupper($test->body_type) . ')' : '' }}</div>
                @if ($test->request_body)
                    <pre>{{ $test->request_body }}</pre>
                @else
                    <div class="v">-</div>
                @endif
            </div>
        </div>
    </section>

    @if ($test->status === 'running')
    @endif
@endsection
