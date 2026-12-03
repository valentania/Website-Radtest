@if ($errors->any())
    <div style="margin:18px 0; padding:14px 16px; border-radius:10px; background:#FEE2E2; border:1px solid #FECACA; color:#B91C1C; font-size:14px;">
        <strong>The configuration could not be saved:</strong>
        <ul style="margin:6px 0 0 18px; padding:0;">
            @foreach (array_unique($errors->all()) as $e)
                <li>{{ $e }}</li>
            @endforeach
        </ul>
    </div>
@endif
