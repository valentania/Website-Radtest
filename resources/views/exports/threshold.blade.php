@php $th = \App\Services\Thresholds::evaluate($t, \App\Services\JtlStats::forTest($t)); @endphp
@if ($th)
    <h2>Thresholds: <span style="color: {{ $th['passed'] ? '#15803D' : '#B91C1C' }};">{{ $th['passed'] ? 'PASSED' : 'FAILED' }}</span></h2>
    <table>
        <thead><tr><th>Rule</th><th>Limit</th><th>Actual</th><th>Result</th></tr></thead>
        <tbody>
            @foreach ($th['checks'] as $c)
                <tr><td>{{ $c['label'] }}</td><td>{{ $c['rule'] }}</td><td>{{ $c['actual'] }}</td><td>{{ $c['ok'] ? 'Pass' : 'Fail' }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endif
