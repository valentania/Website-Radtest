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
            --error: #EF4444;
            --success: #22C55E;
            --border: #E2E8F0;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Poppins', sans-serif; color: var(--text); background: var(--card); }

        .split { display: grid; grid-template-columns: 1fr 1fr; min-height: 100vh; }

        .brand-panel {
            background: linear-gradient(180deg, #3B82F6 0%, #2F5FB8 100%);
            color: #fff;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 18px; padding: 40px;
        }
        .brand-panel .word { font-size: 44px; font-weight: 700; letter-spacing: 1px; }

        .form-panel { display: flex; align-items: center; justify-content: center; padding: 40px 24px; background: var(--card); }
        .form-box { width: 100%; max-width: 380px; }
        .form-box h1 { font-size: 22px; font-weight: 600; text-align: center; margin: 0 0 24px; }

        .field { margin-bottom: 14px; }
        .field input[type="text"], .field input[type="email"], .field input[type="password"] {
            width: 100%; padding: 14px 16px; border: 1px solid var(--border); border-radius: 12px;
            background: var(--bg); font: inherit; font-size: 14px; color: var(--text);
        }
        .field input:focus { outline: 2px solid var(--primary-light); border-color: var(--primary); background: #fff; }
        .err { color: var(--error); font-size: 12px; margin-top: 4px; }

        .row { display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: var(--text-muted); margin: 4px 0 18px; }
        .row label { display: flex; align-items: center; gap: 8px; cursor: pointer; }
        .row a { color: var(--primary); text-decoration: none; }

        .btn-main {
            display: block; width: 100%; padding: 13px; border: 0; border-radius: 12px; cursor: pointer;
            background: var(--primary); color: #fff; font: inherit; font-size: 15px; font-weight: 600;
        }
        .btn-main:hover { background: var(--primary-dark); }

        .or { display: flex; align-items: center; gap: 12px; color: var(--text-muted); font-size: 13px; margin: 18px 0; }
        .or::before, .or::after { content: ''; flex: 1; height: 1px; background: var(--text); opacity: .6; }

        .btn-google {
            display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%;
            padding: 12px; border: 1px solid var(--border); border-radius: 12px; background: var(--bg);
            font: inherit; font-size: 15px; font-weight: 500; color: var(--text); opacity: .55; cursor: not-allowed;
        }
        .soon { font-size: 10px; padding: 2px 8px; border-radius: 999px; background: #fff; border: 1px solid var(--border); color: var(--text-muted); }

        .switch { text-align: center; font-size: 13px; color: var(--text-muted); margin-top: 22px; }
        .switch a { color: var(--primary); text-decoration: none; }
        .status { background: #DCFCE7; color: #15803D; border-radius: 10px; padding: 10px 14px; font-size: 13px; margin-bottom: 16px; }

        @media (max-width: 800px) {
            .split { grid-template-columns: 1fr; }
            .brand-panel { padding: 28px; flex-direction: row; justify-content: center; }
            .brand-panel .word { font-size: 28px; }
            .brand-panel svg { width: 48px; height: 48px; }
        }
    </style>
</head>
<body>
    <div class="split">
        <div class="brand-panel">
            <svg width="150" height="150" viewBox="0 0 100 100" fill="#fff" aria-hidden="true">
                <path d="M12 8h50v28L34 56V30h24L12 62z"/>
                <path d="M12 68l30-22 30 46H46L28 70z"/>
            </svg>
            <div class="word">RADTEST</div>
        </div>

        <div class="form-panel">
            <div class="form-box">
                @yield('content')
            </div>
        </div>
    </div>
    @include('partials.password-toggle')
</body>
</html>
