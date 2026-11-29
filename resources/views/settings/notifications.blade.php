@extends('layouts.app')

@section('title', 'Notification - RADTEST')

@section('content')
    <style>
        .nt-layout { display: grid; grid-template-columns: 200px minmax(0, 1fr); gap: 20px; margin-top: 24px; align-items: start; }
        .nt-col { display: grid; gap: 20px; max-width: 760px; }
        .nt-card h2 { margin: 0 0 2px; font-size: 16px; font-weight: 600; }
        .nt-card .sub { margin: 0 0 14px; font-size: 12px; color: var(--text-muted); }
        .tg { display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 12px 0; border-bottom: 1px solid var(--border); }
        .tg:last-child { border-bottom: 0; }
        .tg strong { display: block; font-size: 14px; font-weight: 500; }
        .tg .d { font-size: 12px; color: var(--text-muted); }
        .sw { position: relative; width: 44px; height: 24px; flex-shrink: 0; margin: 0; }
        .sw input { opacity: 0; width: 0; height: 0; margin: 0; position: absolute; }
        .sw i { position: absolute; inset: 0; background: #CBD5E1; border-radius: 999px; cursor: pointer; transition: .2s; }
        .sw i::before { content: ''; position: absolute; width: 18px; height: 18px; left: 3px; top: 3px; background: #fff; border-radius: 50%; transition: .2s; }
        .sw input:checked + i { background: var(--primary); }
        .sw input:checked + i::before { transform: translateX(20px); }
        .note { background: var(--primary-light); color: #1D4ED8; border-radius: 10px; padding: 12px 14px; font-size: 12px; }
        .actions { display: flex; justify-content: flex-end; gap: 12px; }
        input:disabled { background: var(--bg); color: var(--text-muted); cursor: not-allowed; }
        @media (max-width: 1100px) { .nt-layout { grid-template-columns: 1fr; } }
    </style>

    <h1 class="page-title">Settings</h1>
    <p class="page-subtitle">Manage your RADTEST application preferences and configuration</p>

    @php
        $groups = [
            ['Notification Method', 'Choose how you receive notifications', [
                'in_app' => ['In-App Notifications', 'Receive notifications within the RADTEST application'],
                'email' => ['Email Notifications', 'Receive notifications via email'],
            ]],
            ['System Notifications', 'Stay informed about important RADTEST system events', [
                'jmeter' => ['Load Engine Status', 'Notify me when the load engine becomes unavailable'],
                'system' => ['System Alerts', 'Receive important alerts related to RADTEST'],
                'report' => ['Report Ready', 'Notify me when a generated test report is ready'],
            ]],
            ['Test Notifications', 'Choose which test events you want to be notified about', [
                'completed' => ['Test Completed', 'Receive a notification when a stress test has finished successfully'],
                'failed' => ['Test Failed', 'Receive a notification when a stress test fails during execution'],
                'stopped' => ['Test Stopped', 'Receive a notification when a running stress test is manually stopped'],
                'started' => ['Test Started', 'Receive a notification when a stress test begins execution'],
            ]],
        ];
    @endphp

    <form method="POST" action="{{ route('settings.notifications.update') }}">
        @csrf
        @method('PUT')

        <div class="nt-layout">
            @include('settings._nav', ['active' => 'notification'])

            <div class="nt-col">
                <div class="note">Preferences are saved per account. In-app and email notification delivery is not available in this version.</div>

                @foreach ($groups as [$title, $sub, $items])
                    <section class="card nt-card">
                        <h2>{{ $title }}</h2>
                        <p class="sub">{{ $sub }}</p>

                        @foreach ($items as $key => [$label, $desc])
                            <div class="tg">
                                <div><strong>{{ $label }}</strong><span class="d">{{ $desc }}</span></div>
                                <label class="sw">
                                    <input type="checkbox" name="notify[{{ $key }}]" value="1" @checked(old("notify.$key", $notify[$key]))>
                                    <i></i>
                                </label>
                            </div>

                            @if ($key === 'email')
                                <label style="margin:10px 0 0;">
                                    Email Address
                                    <input type="email" value="{{ $user->email }}" disabled>
                                    <div class="hint">Notifications will be sent to this email address (your account email)</div>
                                </label>
                            @endif
                        @endforeach
                    </section>
                @endforeach

                <div class="actions">
                    <a href="{{ route('settings.notifications') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn">Save Changes</button>
                </div>
            </div>
        </div>
    </form>
@endsection
