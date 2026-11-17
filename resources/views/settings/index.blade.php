@extends('layouts.app')

@section('title', 'Settings - RADTEST')

@section('content')
    <style>
        .st-grid { display: grid; grid-template-columns: 200px minmax(0, 1fr) minmax(0, 1fr); gap: 20px; margin-top: 24px; align-items: start; }
        .st-col { display: grid; gap: 20px; }
        .st-nav a { display: block; padding: 12px 14px; border-radius: 10px; color: var(--text); text-decoration: none; font-size: 14px; font-weight: 500; }
        .st-nav a:hover { background: var(--primary-light); color: var(--primary); }
        .st-card h2 { margin: 0 0 2px; font-size: 16px; font-weight: 600; }
        .st-card .sub { margin: 0 0 18px; font-size: 12px; color: var(--text-muted); }
        .st-card label { margin-bottom: 16px; font-size: 13px; }
        .avatar-big { width: 84px; height: 84px; border-radius: 50%; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 600; margin: 0 auto 18px; }
        input:disabled, select:disabled { background: var(--bg); color: var(--text-muted); cursor: not-allowed; }
        .two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 14px; }
        .tg { display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 12px 0; border-bottom: 1px solid var(--border); }
        .tg:last-of-type { border-bottom: 0; }
        .tg strong { display: block; font-size: 14px; font-weight: 500; }
        .tg span.d { font-size: 12px; color: var(--text-muted); }
        .sw { position: relative; width: 44px; height: 24px; flex-shrink: 0; }
        .sw input { opacity: 0; width: 0; height: 0; margin: 0; }
        .sw i { position: absolute; inset: 0; background: #CBD5E1; border-radius: 999px; cursor: pointer; transition: .2s; }
        .sw i::before { content: ''; position: absolute; width: 18px; height: 18px; left: 3px; top: 3px; background: #fff; border-radius: 50%; transition: .2s; }
        .sw input:checked + i { background: var(--primary); }
        .sw input:checked + i::before { transform: translateX(20px); }
        .note { background: var(--primary-light); color: #1D4ED8; border-radius: 10px; padding: 12px 14px; font-size: 12px; }
        .tag { font-size: 10px; padding: 2px 8px; border-radius: 999px; background: var(--bg); border: 1px solid var(--border); color: var(--text-muted); margin-left: 6px; }
        .st-actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; }
        @media (max-width: 1100px) { .st-grid { grid-template-columns: 1fr; } .st-nav { display: flex; gap: 6px; flex-wrap: wrap; } }
    </style>

    <h1 class="page-title">Settings</h1>
    <p class="page-subtitle">Manage your RADTEST application preferences and configuration</p>

    <form method="POST" action="{{ route('settings.update') }}">
        @csrf
        @method('PUT')

        <div class="st-grid">
            @include('settings._nav', ['active' => 'profile'])

            <div class="st-col">
                {{-- Profile --}}
                <section class="card st-card" id="profile">
                    <h2>Profile</h2>
                    <p class="sub">Manage your account information</p>

                    <div class="avatar-big">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</div>

                    <label>
                        Full Name
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required>
                        @error('name') <div class="error">{{ $message }}</div> @enderror
                    </label>

                    <label>
                        Email Address
                        <input type="email" id="em-input" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="off">
                        @error('email') <div class="error">{{ $message }}</div> @enderror
                    </label>

                    <label id="em-pass" style="{{ $errors->has('current_password') ? '' : 'display:none;' }}">
                        Password saat ini (wajib untuk mengubah email)
                        <input type="password" name="current_password" autocomplete="current-password">
                        @error('current_password') <div class="error">{{ $message }}</div> @enderror
                    </label>
                    <script>
                        (function () {
                            var i = document.getElementById('em-input');
                            var orig = i.defaultValue.toLowerCase();
                            i.addEventListener('input', function () {
                                document.getElementById('em-pass').style.display = i.value.toLowerCase() !== orig ? 'block' : 'none';
                            });
                        })();
                    </script>


                    <label>
                        Role
                        <input type="text" value="User" disabled>
                    </label>

                    <a class="btn btn-secondary" style="color:var(--primary); border-color:var(--primary);" href="{{ route('settings.password') }}">Change Password</a>
                    <a href="{{ route('profile.edit') }}#delete" style="display:block; margin-top:14px; font-size:13px; color:var(--error); text-decoration:none;">Delete Account</a>
                </section>

                {{-- Notifications --}}
                <section class="card st-card" id="notification">
                    <h2>Notifications</h2>
                    <p class="sub">Choose which notifications you want to receive. Preferensi disimpan, pengiriman notifikasi belum tersedia.</p>

                    @php
                        $items = [
                            'completed' => ['Test Completed', 'Notify me when a stress test has finished'],
                            'failed' => ['Test Failed', 'Notify me when a stress test failed'],
                            'stopped' => ['Test Stopped', 'Notify me when a running test is stopped'],
                            'system' => ['System Alerts', 'Notify me about important system events'],
                        ];
                    @endphp

                    @foreach ($items as $key => [$title, $desc])
                        <div class="tg">
                            <div><strong>{{ $title }}</strong><span class="d">{{ $desc }}</span></div>
                            <label class="sw" style="margin:0;">
                                <input type="checkbox" name="notify[{{ $key }}]" value="1" @checked(old("notify.$key", $notify[$key]))>
                                <i></i>
                            </label>
                        </div>
                    @endforeach
                </section>
            </div>

            <div class="st-col">
                {{-- Preferences --}}
                @include('partials.settings-preferences')

                {{-- Test Defaults --}}
                <section class="card st-card">
                    <h2>Test Defaults</h2>
                    <p class="sub">Dipakai sebagai isian awal di form New Stress Test</p>

                    <div class="two">
                        <label>
                            Default Virtual Users
                            <input type="number" name="def_users" min="1" max="1000" value="{{ old('def_users', $defaults['users']) }}">
                            @error('def_users') <div class="error">{{ $message }}</div> @enderror
                        </label>

                        <label>
                            Default Test Duration
                            <select name="def_duration">
                                @foreach ([30, 60, 120, 300, 600, 1800, 3600] as $d)
                                    <option value="{{ $d }}" @selected((int) old('def_duration', $defaults['duration']) === $d)>{{ $d }} Second</option>
                                @endforeach
                            </select>
                            @error('def_duration') <div class="error">{{ $message }}</div> @enderror
                        </label>

                        <label>
                            Default Ramp-Up Time
                            <select name="def_ramp">
                                @foreach ([0, 5, 10, 30, 60] as $r)
                                    <option value="{{ $r }}" @selected((int) old('def_ramp', $defaults['ramp']) === $r)>{{ $r }} Second</option>
                                @endforeach
                            </select>
                            @error('def_ramp') <div class="error">{{ $message }}</div> @enderror
                        </label>

                        <label>
                            Default HTTP Method
                            <select name="def_method">
                                <option value="GET" @selected(old('def_method', $defaults['method']) === 'GET')>GET</option>
                                <option value="POST" @selected(old('def_method', $defaults['method']) === 'POST')>POST</option>
                            </select>
                            @error('def_method') <div class="error">{{ $message }}</div> @enderror
                        </label>
                    </div>

                    <div class="note">These values are only default and can be changed for each stress test. Saat dijalankan, batas sementara adalah 100 virtual users dan 300 detik.</div>
                </section>
            </div>
        </div>

        <div class="st-actions">
            <a href="{{ route('settings') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn">Save Changes</button>
        </div>
    </form>
@endsection
