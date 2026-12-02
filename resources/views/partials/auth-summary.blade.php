@if ($test->auth_type === 'bearer' || $test->cookie_value || ! empty($test->headers))
<section class="card" style="margin-top:24px;">
    <h2 class="h2">Authorization & Headers</h2>
    <div class="cfg-grid">
        @if ($test->auth_type === 'bearer')
            <div class="cfg-item"><div class="k">Authorization</div><div class="v">Bearer {{ \App\Services\Mask::secret($test->auth_type_token) }}</div></div>
        @endif
        @if ($test->cookie_value)
            <div class="cfg-item"><div class="k">Cookie</div><div class="v">{{ \App\Services\Mask::secret($test->cookie_value) }}</div></div>
        @endif
        @foreach ((array) $test->headers as $h)
            <div class="cfg-item"><div class="k">{{ $h['name'] }}</div><div class="v">{{ \App\Services\Mask::secret($h['value']) }}</div></div>
        @endforeach
    </div>
</section>
@endif
