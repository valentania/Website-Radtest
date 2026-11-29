@php
    $s = \App\Http\Controllers\SettingsController::read($user);
    $currentTz = $s['timezone'] ?? 'Asia/Jakarta';
@endphp
<section class="card st-card" id="general">
    <h2>Preferences</h2>
    <p class="sub">Time Zone applies to every time shown in your account</p>

    <label>Time Zone
        <select name="timezone">
            @foreach (\App\Casts\UserTimezone::ZONES as $value => $label)
                <option value="{{ $value }}" @selected(old('timezone', $currentTz) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('timezone') <div class="error">{{ $message }}</div> @enderror
    </label>

    <label>Language
        <select disabled><option>English</option></select>
        <div class="hint">English only for now.</div>
    </label>

    <label>Theme
        <select disabled><option>Light</option></select>
        <div class="hint">RADTEST uses a light theme by design.</div>
    </label>
</section>
