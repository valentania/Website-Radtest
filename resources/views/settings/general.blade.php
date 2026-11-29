@extends('layouts.app')

@section('title', 'General - RADTEST')

@section('content')
    <style>
        .gn-layout { display: grid; grid-template-columns: 200px minmax(0, 1fr); gap: 20px; margin-top: 24px; align-items: start; }
        .gn-col { display: grid; gap: 20px; max-width: 820px; }
        .gn-card h2 { margin: 0 0 2px; font-size: 16px; font-weight: 600; }
        .gn-card .sub { margin: 0 0 18px; font-size: 12px; color: var(--text-muted); }
        .gn-two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 18px; }
        .gn-card label { font-size: 13px; margin-bottom: 16px; }
        input:disabled, select:disabled { background: var(--bg); color: var(--text-muted); cursor: not-allowed; }
        .tg { display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 12px 0; }
        .tg strong { display: block; font-size: 14px; font-weight: 500; }
        .tg .d { font-size: 12px; color: var(--text-muted); }
        .sw { position: relative; width: 44px; height: 24px; flex-shrink: 0; margin: 0 !important; }
        .sw input { opacity: 0; width: 0; height: 0; margin: 0; position: absolute; }
        .sw i { position: absolute; inset: 0; background: #CBD5E1; border-radius: 999px; cursor: pointer; transition: .2s; }
        .sw i::before { content: ''; position: absolute; width: 18px; height: 18px; left: 3px; top: 3px; background: #fff; border-radius: 50%; transition: .2s; }
        .sw input:checked + i { background: var(--primary); }
        .sw input:checked + i::before { transform: translateX(20px); }
        .actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 8px; }
        .eng-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
        .pill { font-size: 12px; padding: 4px 12px; border-radius: 999px; font-weight: 500; }
        .pill-ok { background: #DCFCE7; color: #15803D; }
        .pill-warn { background: #FEF3C7; color: #92400E; }
        .pill-bad { background: #FEE2E2; color: #B91C1C; }
        .eng-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin: 6px 0 18px; }
        .eng-grid .k { font-size: 12px; color: var(--text-muted); }
        .eng-grid .v { font-size: 14px; font-weight: 600; margin-top: 4px; word-break: break-all; }
        @media (max-width: 1100px) { .gn-layout { grid-template-columns: 1fr; } }
        @media (max-width: 700px) { .gn-two { grid-template-columns: 1fr; } }
    </style>

    @php
        $engine = session('engine');
        $path = config('engine.path');
        $exists = is_executable($path);
    @endphp

    <h1 class="page-title">Settings</h1>
    <p class="page-subtitle">Manage your RADTEST application preferences and configuration</p>

    <div class="gn-layout">
        @include('settings._nav', ['active' => 'general'])

        <div class="gn-col">
            <form method="POST" action="{{ route('settings.general.update') }}">
                @csrf
                @method('PUT')

                <section class="card gn-card">
                    <h2>General Settings</h2>
                    <p class="sub">Configure general RADTEST preferences. Nilai default dipakai sebagai isian awal di form New Stress Test.</p>

                    <div class="gn-two">
                        <label>Application Name
                            <input type="text" value="{{ config('app.name') }}" disabled>
                        </label>
                        <label>Default Time Zone
                            <select disabled><option>Asia/Jakarta (GMT+7)</option></select>
                        </label>

                        <label>Default HTTP Method
                            <select name="def_method">
                                <option value="GET" @selected(old('def_method', $defaults['method']) === 'GET')>GET</option>
                                <option value="POST" @selected(old('def_method', $defaults['method']) === 'POST')>POST</option>
                            </select>
                            @error('def_method') <div class="error">{{ $message }}</div> @enderror
                        </label>
                        <label>Default Test Duration
                            <select name="def_duration">
                                @foreach ([30, 60, 120, 300] as $d)
                                    <option value="{{ $d }}" @selected((int) old('def_duration', $defaults['duration']) === $d)>{{ $d }} seconds</option>
                                @endforeach
                            </select>
                            @error('def_duration') <div class="error">{{ $message }}</div> @enderror
                        </label>

                        <label>Default Virtual Users
                            <input type="number" name="def_users" min="1" max="{{ $maxUsers }}" value="{{ old('def_users', $defaults['users']) }}">
                            <div class="hint">1 - {{ $maxUsers }}</div>
                            @error('def_users') <div class="error">{{ $message }}</div> @enderror
                        </label>
                        <label>Default Ramp-Up Time
                            <select name="def_ramp">
                                @foreach ([0, 5, 10, 30, 60] as $r)
                                    <option value="{{ $r }}" @selected((int) old('def_ramp', $defaults['ramp']) === $r)>{{ $r }} seconds</option>
                                @endforeach
                            </select>
                            @error('def_ramp') <div class="error">{{ $message }}</div> @enderror
                        </label>
                    </div>

                    <div class="tg">
                        <div>
                            <strong>Enable Confirmation Before Starting Test</strong>
                            <span class="d">Ask for confirmation before a stress test begins</span>
                        </div>
                        <label class="sw">
                            <input type="checkbox" name="confirm_run" value="1" @checked(old('confirm_run', $confirmRun))>
                            <i></i>
                        </label>
                    </div>
                </section>

                <div class="actions">
                    <a href="{{ route('settings.general') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn">Save Changes</button>
                </div>
            </form>

            <section class="card gn-card">
                <div class="eng-head">
                    <div>
                        <h2>Go Load Engine</h2>
                        <p class="sub">Configure the load engine execution environment</p>
                    </div>
                    @if ($engine && $engine['ok'])
                        <span class="pill pill-ok">Connected</span>
                    @elseif ($engine)
                        <span class="pill pill-bad">Failed</span>
                    @elseif ($exists)
                        <span class="pill pill-warn">Not tested yet</span>
                    @else
                        <span class="pill pill-bad">Not found</span>
                    @endif
                </div>

                <div class="eng-grid">
                    <div><div class="k">Engine Status</div><div class="v">{{ $exists ? 'Available' : 'Not found' }}</div></div>
                    <div><div class="k">Engine Version</div><div class="v">{{ $engine && $engine['ok'] ? 'radload ' . $engine['version'] : 'Klik Test Connection' }}</div></div>
                    <div><div class="k">Engine Location</div><div class="v">{{ $path }}</div></div>
                </div>

                @if ($engine && ! $engine['ok'])
                    <div class="error" style="margin-bottom:12px;">{{ $engine['message'] }}</div>
                @endif

                <form method="POST" action="{{ route('settings.general.test') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary" style="color:var(--primary); border-color:var(--primary);" id="tc-btn">Test Connection</button>
                    <span class="hint" id="tc-note" style="display:none; margin-left:10px;">Checking... this can take up to 10 seconds</span>
                </form>
            </section>
        </div>
    </div>

    <script>
        document.getElementById('tc-btn').closest('form').addEventListener('submit', function () {
            document.getElementById('tc-note').style.display = 'inline';
        });
    </script>
@endsection
