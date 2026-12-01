@extends('layouts.app')

@section('title', 'History - RADTEST')

@section('content')
    <style>
        .head-row { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .filters { display: flex; gap: 8px; flex-wrap: wrap; margin: 22px 0 16px; }
        .chip { padding: 7px 14px; border-radius: 999px; font-size: 13px; font-weight: 500; text-decoration: none; color: var(--text-muted); background: var(--card); border: 1px solid var(--border); }
        .chip:hover { border-color: var(--primary); color: var(--primary); }
        .chip.on { background: var(--primary); border-color: var(--primary); color: #fff; }
        .url-cell { max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .link { color: var(--primary); text-decoration: none; font-weight: 600; }
        .link:hover { text-decoration: underline; }
    </style>

    <div class="head-row">
        <div>
            <h1 class="page-title">Test History</h1>
            <p class="page-subtitle">List of all tests you have created.</p>
        </div>
        <a class="btn" href="{{ route('stress-tests.create') }}">+ New Stress Test</a>
    </div>

    <div class="filters">
        <a class="chip" href="{{ route('compare') }}">Compare tests</a>
        <a class="chip {{ $status === null ? 'on' : '' }}" href="{{ route('history') }}">All ({{ $allCount }})</a>
        @foreach ($statuses as $s)
            <a class="chip {{ $status === $s ? 'on' : '' }}" href="{{ route('history', ['status' => $s]) }}">
                {{ ucfirst($s) }} ({{ $counts[$s] ?? 0 }})
            </a>
        @endforeach
    </div>

    <section class="card">
        @if ($tests->isEmpty())
            <div class="empty">
                @if ($status)
                    <p style="margin:0 0 14px;">Tidak ada test dengan status {{ $status }}.</p>
                    <a class="btn btn-secondary" href="{{ route('history') }}">Lihat semua</a>
                @else
                    <p style="margin:0 0 14px;">No stress tests yet. Create your first configuration.</p>
                    <a class="btn" href="{{ route('stress-tests.create') }}">+ New Stress Test</a>
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table" style="margin-top:0;">
                    <thead>
                        <tr>
                            <th>Test Name</th>
                            <th>Target</th>
                            <th>Method</th>
                            <th>Users</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Avg Response</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tests as $test)
                            <tr>
                                <td><a class="link" href="{{ route('stress-tests.show', $test) }}">{{ $test->name }}</a></td>
                                <td class="url-cell" title="{{ $test->target_url }}">{{ $test->target_url }}</td>
                                <td>{{ $test->method }}</td>
                                <td>{{ $test->virtual_users }}</td>
                                <td>{{ $test->duration_seconds }} s</td>
                                <td><span class="badge badge-{{ $test->status }}">{{ ucfirst($test->status) }}</span></td>
                                <td>{{ $test->avg_response_time_ms !== null ? $test->avg_response_time_ms . ' ms' : '-' }}</td>
                                <td class="muted">{{ $test->created_at->format('d M Y, H:i') }}</td>
                                <td><a class="btn btn-secondary" style="padding:6px 12px; font-size:13px;" href="{{ route('stress-tests.show', $test) }}">Detail</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
