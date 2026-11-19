@extends('layouts.app')

@section('title', 'Search - RADTEST')

@section('content')
    <h1 class="page-title">Search</h1>
    <p class="page-subtitle">
        @if ($q === '')
            Ketik nama test atau target URL di kolom pencarian.
        @else
            {{ $results->count() }} hasil untuk "{{ $q }}"
        @endif
    </p>

    <section class="card" style="margin-top:24px;">
        @if ($q === '')
            <div class="empty">No search keyword yet.</div>
        @elseif ($results->isEmpty())
            <div class="empty">Tidak ada test yang cocok.</div>
        @else
            <div class="table-wrap">
                <table class="table" style="margin-top:0;">
                    <thead><tr><th>Test Name</th><th>Target</th><th>Status</th><th>Created</th></tr></thead>
                    <tbody>
                        @foreach ($results as $t)
                            <tr>
                                <td><a href="{{ route('stress-tests.show', $t) }}" style="color:var(--primary); text-decoration:none; font-weight:600;">{{ $t->name }}</a></td>
                                <td>{{ $t->method }} {{ $t->target_url }}</td>
                                <td><span class="badge badge-{{ $t->status }}">{{ ucfirst($t->status) }}</span></td>
                                <td class="muted">{{ $t->created_at->format('d M Y, H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
