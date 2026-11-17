<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'RADTEST')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #3B82F6;
            --primary-dark: #2563EB;
            --primary-light: #DBEAFE;
            --bg: #F8FAFC;
            --card: #FFFFFF;
            --text: #1E293B;
            --text-muted: #64748B;
            --success: #22C55E;
            --warning: #F59E0B;
            --error: #EF4444;
            --border: #E2E8F0;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            background-color: var(--bg);
            color: var(--text);
        }

        /* ---------- Sidebar (biru, sesuai Figma) ---------- */
        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: 240px;
            background-color: var(--primary);
            color: white;
            padding: 0;
            z-index: 20;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 26px 24px 30px;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 24px;
            margin: 0;
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }

        .nav-link:hover { background-color: rgba(255, 255, 255, 0.15); }

        .nav-link.active {
            background-color: white;
            color: var(--primary);
            font-weight: 600;
        }

        .nav-link.disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .nav-link.disabled:hover { background-color: transparent; }

        .soon {
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 999px;
            background-color: rgba(255, 255, 255, 0.2);
        }

        /* ---------- Area utama + topbar ---------- */
        .main { margin-left: 240px; }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            padding: 14px 32px;
            background-color: var(--card);
            border-bottom: 1px solid var(--border);
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            max-width: 560px;
            padding: 8px 14px;
            background-color: var(--bg);
            border-radius: 10px;
            color: var(--text-muted);
        }

        .search-box input {
            border: 0;
            background: transparent;
            margin: 0;
            padding: 2px 0;
            outline: none;
            font: inherit;
            font-size: 14px;
            width: 100%;
        }

        .topbar-right { display: flex; align-items: center; gap: 18px; }
        .icon-btn { color: var(--text-muted); display: flex; opacity: 0.6; cursor: not-allowed; }

        .profile { display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 500; }

        .avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background-color: var(--primary-light);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .content { padding: 28px 32px; }

        .page-title { font-size: 24px; font-weight: 600; margin: 0; }
        .page-subtitle { color: var(--text-muted); font-size: 14px; margin: 4px 0 0; }
        .muted { color: var(--text-muted); font-size: 13px; }

        /* ---------- Card & grid ---------- */
        .card {
            background-color: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 18px;
            margin: 24px 0;
        }

        .stat-label { color: var(--text-muted); font-size: 13px; }
        .stat-number { font-size: 28px; font-weight: 600; margin-top: 10px; }

        /* ---------- Tombol ---------- */
        .btn {
            display: inline-block;
            padding: 11px 18px;
            background-color: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            border: 0;
            cursor: pointer;
            font: inherit;
            font-size: 14px;
            font-weight: 500;
        }

        .btn:hover { background-color: var(--primary-dark); }

        .btn-secondary {
            background-color: var(--card);
            color: var(--text);
            border: 1px solid var(--border);
        }

        .btn-secondary:hover { background-color: var(--bg); }

        /* ---------- Form ---------- */
        label {
            display: block;
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 20px;
        }

        input, select {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            margin-top: 8px;
            font: inherit;
            font-size: 14px;
            color: var(--text);
            background-color: var(--card);
        }

        input:focus, select:focus {
            outline: 2px solid var(--primary-light);
            border-color: var(--primary);
        }

        .hint { color: var(--text-muted); font-size: 12px; font-weight: 400; margin-top: 4px; }
        .error { color: var(--error); font-size: 13px; font-weight: 400; margin-top: 4px; }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 20px;
        }

        /* ---------- Tabel ---------- */
        .table-wrap { overflow-x: auto; }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            font-size: 14px;
        }

        th, td {
            padding: 14px 10px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }

        th { color: var(--text-muted); font-size: 12px; font-weight: 500; }

        /* ---------- Badge status ---------- */
        .badge {
            display: inline-block;
            padding: 3px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-pending   { background-color: #FEF3C7; color: #B45309; }
        .badge-running   { background-color: var(--primary-light); color: #1D4ED8; }
        .badge-completed { background-color: #DCFCE7; color: #15803D; }
        .badge-failed    { background-color: #FEE2E2; color: #B91C1C; }
        .badge-stopped   { background-color: #F1F5F9; color: var(--text-muted); }

        /* ---------- Alert & empty state ---------- */
        .alert {
            padding: 14px 16px;
            background-color: #DCFCE7;
            color: #15803D;
            border: 1px solid #BBF7D0;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .empty {
            text-align: center;
            padding: 40px 10px;
            color: var(--text-muted);
        }

        /* ---------- Responsif ---------- */
        @media (max-width: 900px) {
            .sidebar { width: 190px; }
            .main { margin-left: 190px; }
            .topbar, .content { padding-left: 20px; padding-right: 20px; }
            .form-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 600px) {
            .sidebar { position: static; width: 100%; }
            .main { margin-left: 0; }
            .profile span { display: none; }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="brand">
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 21V3h7a5 5 0 0 1 0 10H6"></path>
                <path d="M12 13l6 8"></path>
            </svg>
            RADTEST
        </div>

        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
           href="{{ route('dashboard') }}">
            Dashboard
        </a>

        <a class="nav-link {{ request()->routeIs('stress-tests.create') ? 'active' : '' }}"
           href="{{ route('stress-tests.create') }}">
            New Stress Test
        </a>

        <a class="nav-link {{ request()->routeIs('history', 'stress-tests.show') ? 'active' : '' }}" href="{{ route('history') }}">
            History
        </a>

        <a class="nav-link {{ request()->routeIs('reports') ? 'active' : '' }}" href="{{ route('reports') }}">
            Report
        </a>
        <a class="nav-link {{ request()->routeIs('settings*', 'profile.edit') ? 'active' : '' }}" href="{{ route('settings') }}">
            Settings
        </a>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="search-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="M21 21l-4.3-4.3"></path>
                </svg>
                <form method="GET" action="{{ route('search') }}" style="margin:0; flex:1;"><input type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Search test atau target URL" autocomplete="off"></form>
            </div>

            <div class="topbar-right">
                <span class="icon-btn" title="Notifikasi belum tersedia">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.7 21a2 2 0 0 1-3.4 0"></path>
                    </svg>
                </span>
                <div class="profile">
                    @if (auth()->user()->avatar_path)<img src="{{ asset('storage/' . auth()->user()->avatar_path) }}" alt="" style="width:34px; height:34px; border-radius:50%; object-fit:cover;">@else<div class="avatar">{{ strtoupper(mb_substr(auth()->user()->name ?? 'U', 0, 1)) }}</div>@endif
                    <a href="{{ route('settings') }}" title="Settings" style="display:flex; align-items:center; gap:10px; color:inherit; text-decoration:none;"><span>{{ auth()->user()->name ?? '' }}</span></a>
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn btn-secondary" style="padding:6px 12px; font-size:13px;">Logout</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="content">
            @if (session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif

            @yield('content')
        </main>
    </div>
    @include('partials.confirm-dialog')
</body>
</html>
