@extends('layouts.app')

@section('title', 'Update Password - RADTEST')

@section('content')
    <style>
        .pw-layout { display: grid; grid-template-columns: 200px minmax(0, 1fr); gap: 20px; margin-top: 24px; align-items: start; }
        .pw-card { max-width: 760px; }
        .pw-card h2 { margin: 0 0 4px; font-size: 18px; font-weight: 600; }
        .pw-card .sub { margin: 0 0 24px; font-size: 13px; color: var(--text-muted); }
        .pw-actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 12px; }
        .okbox { background: #DCFCE7; color: #15803D; border-radius: 10px; padding: 12px 14px; font-size: 14px; margin-bottom: 18px; }
        .btn:disabled { opacity: .5; cursor: not-allowed; }
        @media (max-width: 1100px) { .pw-layout { grid-template-columns: 1fr; } }
    </style>

    @include('partials.back-link')
    <h1 class="page-title">Settings</h1>
    <p class="page-subtitle">Manage your RADTEST application preferences and configuration</p>

    <div class="pw-layout">
        @include('settings._nav', ['active' => 'profile'])

        <section class="card pw-card">
            <h2>Update Password</h2>
            <p class="sub">Enter your current password and choose a new password</p>

            @if (session('status') === 'password-updated')
                <div class="okbox">Password updated successfully.</div>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                @method('PUT')

                <label>
                    Current Password
                    <input type="password" name="current_password" placeholder="Enter your current password" autocomplete="current-password" required>
                    @error('current_password', 'updatePassword') <div class="error">{{ $message }}</div> @enderror
                </label>

                <label>
                    New Password
                    <input type="password" id="pw-new" name="password" placeholder="Enter your new password" autocomplete="new-password" required>
                    <div class="hint">Use at least 8 characters with a combination of letters and numbers</div>
                    @error('password', 'updatePassword') <div class="error">{{ $message }}</div> @enderror
                </label>

                <label>
                    Confirm New Password
                    <input type="password" id="pw-confirm" name="password_confirmation" placeholder="Re-enter your new password" autocomplete="new-password" required>
                    <div class="hint" id="pw-match" style="display:none; color:#15803D;">&#10003; Password match</div>
                    <div class="error" id="pw-nomatch" style="display:none;">Passwords do not match</div>
                </label>

                <div class="pw-actions">
                    <a href="{{ route('settings') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn" id="pw-submit" disabled>Update Password</button>
                </div>
            </form>
        </section>
    </div>

    <script>
        (function () {
            var a = document.getElementById('pw-new');
            var b = document.getElementById('pw-confirm');
            var ok = document.getElementById('pw-match');
            var bad = document.getElementById('pw-nomatch');
            var btn = document.getElementById('pw-submit');
            function sync() {
                var filled = b.value !== '';
                var same = filled && a.value === b.value;
                ok.style.display = same ? 'block' : 'none';
                bad.style.display = filled && !same ? 'block' : 'none';
                btn.disabled = !same;
            }
            a.addEventListener('input', sync);
            b.addEventListener('input', sync);
            sync();
        })();
    </script>
@endsection
