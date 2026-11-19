@extends('layouts.app')

@section('title', 'Profile - RADTEST')

@section('content')
    <style>
        .pf-grid { display: grid; gap: 20px; max-width: 720px; margin-top: 24px; }
        .pf-card h2 { margin: 0 0 4px; font-size: 16px; font-weight: 600; }
        .pf-card .sub { margin: 0 0 18px; font-size: 13px; color: var(--text-muted); }
        .pf-ok { color: #15803D; font-size: 13px; margin-left: 12px; }
        .pf-danger { border-color: #FECACA; }
        .btn-danger { background: var(--error); }
        .btn-danger:hover { background: #DC2626; }
        .warn { background: #FEF3C7; color: #92400E; border-radius: 10px; padding: 12px 14px; font-size: 13px; margin-bottom: 16px; }
    </style>

    <a href="{{ route('settings') }}" style="font-size:13px; color:var(--text-muted); text-decoration:none;">&larr; Back to Settings</a>
    <h1 class="page-title">Profile</h1>
    <p class="page-subtitle">Kelola informasi akun dan keamanan.</p>

    <div class="pf-grid">
        {{-- Informasi profil --}}
        <section class="card pf-card">
            <h2>Profile Information</h2>
            <p class="sub">Ubah nama dan email akunmu.</p>

            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PATCH')

                <label>
                    Name
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name">
                    @error('name') <div class="error">{{ $message }}</div> @enderror
                </label>

                <label>
                    Email
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="username">
                    @error('email') <div class="error">{{ $message }}</div> @enderror
                </label>

                <button type="submit" class="btn">Save</button>
                @if (session('status') === 'profile-updated')
                    <span class="pf-ok">Tersimpan.</span>
                @endif
            </form>
        </section>

        {{-- Ganti password --}}
        <section class="card pf-card" id="password">
            <h2>Change Password</h2>
            <p class="sub">Use a long, unique password (at least 12 characters).</p>

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                @method('PUT')

                <label>
                    Current password
                    <input type="password" name="current_password" autocomplete="current-password">
                    @error('current_password', 'updatePassword') <div class="error">{{ $message }}</div> @enderror
                </label>

                <label>
                    New password
                    <input type="password" name="password" autocomplete="new-password">
                    @error('password', 'updatePassword') <div class="error">{{ $message }}</div> @enderror
                </label>

                <label>
                    Confirm new password
                    <input type="password" name="password_confirmation" autocomplete="new-password">
                    @error('password_confirmation', 'updatePassword') <div class="error">{{ $message }}</div> @enderror
                </label>

                <button type="submit" class="btn">Update Password</button>
                @if (session('status') === 'password-updated')
                    <span class="pf-ok">Password diperbarui.</span>
                @endif
            </form>
        </section>

        {{-- Hapus akun --}}
        <section class="card pf-card pf-danger" id="delete">
            <h2 style="color:var(--error);">Delete Account</h2>
            <p class="sub">Akun dan <strong>semua test beserta hasilnya</strong> akan dihapus permanen.</p>

            <div class="warn">This action cannot be undone. Enter your password to continue.</div>

            <form method="POST" action="{{ route('profile.destroy') }}" data-confirm="Your account and all tests with their results will be permanently deleted." data-confirm-title="Delete account?" data-confirm-ok="Delete Account">
                @csrf
                @method('DELETE')

                <label>
                    Password
                    <input type="password" id="del-pass" name="password" autocomplete="current-password" required>
                    @error('password', 'userDeletion') <div class="error">{{ $message }}</div> @enderror
                </label>

                <button type="submit" id="del-btn" class="btn btn-danger" disabled>Delete Account</button>
            </form>
        </section>
    </div>
@include('partials.delete-guard')
@endsection
