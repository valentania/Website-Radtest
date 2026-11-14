@php
    $s = \App\Http\Controllers\SettingsController::read($user);
    $currentTz = $s['timezone'] ?? 'Asia/Jakarta';
@endphp
<section class="card st-card" id="general">
    <h2>Preferences</h2>
    <p class="sub">Time Zone berlaku untuk semua waktu yang tampil di akunmu</p>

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
        <div class="hint">Hanya English untuk saat ini.</div>
    </label>

    <label>Theme
        <select disabled><option>Light</option></select>
        <div class="hint">RADTEST memakai tema terang sesuai desain.</div>
    </label>
</section>
