@php
    $back = url()->previous();
    if ($back === url()->current() || ! str_starts_with($back, url('/'))) {
        $back = route('settings');
    }
@endphp
<a href="{{ $back }}" style="display:inline-block; margin-bottom:10px; font-size:13px; color:var(--text-muted); text-decoration:none;">&larr; Kembali</a>
