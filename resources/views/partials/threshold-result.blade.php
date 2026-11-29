@php $th = \App\Services\Thresholds::evaluate($test, $st); @endphp
@if ($th)
<section class="card" style="margin-top:24px; border-color: {{ $th['passed'] ? '#BBF7D0' : '#FECACA' }};">
    <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:12px;">
        <h2 class="h2" style="margin:0;">Thresholds</h2>
        <span class="badge {{ $th['passed'] ? 'badge-completed' : 'badge-failed' }}" style="font-size:13px; padding:4px 16px;">{{ $th['passed'] ? 'PASSED' : 'FAILED' }}</span>
    </div>
    <div class="table-wrap">
        <table class="table" style="margin-top:0;">
            <thead><tr><th>Rule</th><th>Limit</th><th>Actual</th><th>Result</th></tr></thead>
            <tbody>
                @foreach ($th['checks'] as $c)
                    <tr>
                        <td>{{ $c['label'] }}</td>
                        <td>{{ $c['rule'] }}</td>
                        <td><strong>{{ $c['actual'] }}</strong></td>
                        <td><span class="badge {{ $c['ok'] ? 'badge-completed' : 'badge-failed' }}">{{ $c['ok'] ? 'Pass' : 'Fail' }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif
