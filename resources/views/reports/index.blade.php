@extends('layouts.app')

@section('title', 'Report - RADTEST')

@section('content')
    <style>
        .sum-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin: 22px 0; }
        .link { color: var(--primary); text-decoration: none; font-weight: 600; }
        .link:hover { text-decoration: underline; }
        .url-cell { max-width: 240px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    </style>

    <h1 class="page-title">Test Report</h1>
    <p class="page-subtitle">Ringkasan hasil pengujian yang sudah selesai atau dihentikan.</p>

    <div class="sum-grid">
        <div class="card"><div class="stat-label">Reported Tests</div><div class="stat-number">{{ $summary['count'] }}</div></div>
        <div class="card"><div class="stat-label">Total Requests</div><div class="stat-number">{{ $summary['count'] > 0 ? number_format($summary['requests']) : '-' }}</div></div>
        <div class="card"><div class="stat-label">Overall Success Rate</div><div class="stat-number">{{ $summary['success_rate'] !== null ? $summary['success_rate'] . '%' : '-' }}</div></div>
    </div>

    <section class="card">
        @if ($tests->isEmpty())
            <div class="empty">
                <p style="margin:0 0 14px;">Belum ada test yang selesai. Jalankan test dulu untuk melihat laporannya.</p>
                <a class="btn" href="{{ route('history') }}">Buka History</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table" style="margin-top:0;">
                    <thead>
                        <tr>
                            <th>Test Name</th>
                            <th>Target</th>
                            <th>Status</th>
                            <th>Total Req</th>
                            <th>Success Rate</th>
                            <th>Avg Resp</th>
                            <th>Max Resp</th>
                            <th>Throughput</th>
                            <th>Error Rate</th>
                            <th>Completed</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tests as $t)
                            @php
                                $sr = $t->total_requests > 0
                                    ? round(($t->successful_requests / $t->total_requests) * 100, 1)
                                    : null;
                            @endphp
                            <tr>
                                <td><a class="link" href="{{ route('stress-tests.show', $t) }}">{{ $t->name }}</a></td>
                                <td class="url-cell" title="{{ $t->target_url }}">{{ $t->method }} {{ $t->target_url }}</td>
                                <td><span class="badge badge-{{ $t->status }}">{{ ucfirst($t->status) }}</span></td>
                                <td>{{ number_format($t->total_requests) }}</td>
                                <td>{{ $sr !== null ? $sr . '%' : '-' }}</td>
                                <td>{{ $t->avg_response_time_ms !== null ? $t->avg_response_time_ms . ' ms' : '-' }}</td>
                                <td>{{ $t->max_response_time_ms !== null ? $t->max_response_time_ms . ' ms' : '-' }}</td>
                                <td>{{ $t->throughput !== null ? $t->throughput . ' req/s' : '-' }}</td>
                                <td>{{ $t->error_rate !== null ? $t->error_rate . '%' : '-' }}</td>
                                <td class="muted">{{ $t->completed_at ? $t->completed_at->format('d M Y, H:i') : '-' }}</td>
                                <td><a class="btn btn-secondary" style="padding:6px 12px; font-size:13px;" href="{{ route('stress-tests.show', $t) }}">Detail</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
