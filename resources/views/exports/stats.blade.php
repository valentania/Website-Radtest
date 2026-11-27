@php $st = \App\Services\JtlStats::forTest($t); @endphp
@if ($st)
    <h2>Response time percentiles</h2>
    <table>
        <thead><tr><th>Min</th>@foreach ($st['p'] as $pct => $ms)<th>p{{ $pct }}</th>@endforeach</tr></thead>
        <tbody><tr><td>{{ $st['min'] }} ms</td>@foreach ($st['p'] as $ms)<td>{{ $ms }} ms</td>@endforeach</tr></tbody>
    </table>
    <h2>Status code breakdown</h2>
    <table>
        <thead><tr><th>Code</th><th>Requests</th><th>Share</th></tr></thead>
        <tbody>
            @foreach ($st['codes'] as $code => $n)
                <tr><td>{{ $code }}</td><td>{{ number_format($n) }}</td><td>{{ round($n / $st['total'] * 100, 2) }}%</td></tr>
            @endforeach
        </tbody>
    </table>
@endif
