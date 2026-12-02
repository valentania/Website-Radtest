@if ($t->auth_type === 'bearer' || $t->cookie_value || ! empty($t->headers))
    <h2>Authorization & Headers</h2>
    <table>
        @if ($t->auth_type === 'bearer')
            <tr><td>Authorization</td><td>Bearer {{ \App\Services\Mask::secret($t->auth_type_token) }}</td></tr>
        @endif
        @if ($t->cookie_value)
            <tr><td>Cookie</td><td>{{ \App\Services\Mask::secret($t->cookie_value) }}</td></tr>
        @endif
        @foreach ((array) $t->headers as $h)
            <tr><td>{{ $h['name'] }}</td><td>{{ \App\Services\Mask::secret($h['value']) }}</td></tr>
        @endforeach
    </table>
@endif
