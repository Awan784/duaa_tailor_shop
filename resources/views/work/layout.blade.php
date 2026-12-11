<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>@yield('title', 'My Jobs') — Darzi Shop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @php
        $roleType = (int) (auth()->user()->user_type ?? 0);
        $roleTheme = match ($roleType) {
            6 => 'theme-cutter',
            7 => 'theme-stitcher',
            8 => 'theme-checker',
            9 => 'theme-cutter',
            default => 'theme-cutter',
        };
    @endphp
    <style>
        :root {
            --bg: #f4f1ea;
            --card: #ffffff;
            --ink: #1f1d1a;
            --muted: #6f6a63;
            --line: #e6e0d4;
            --ok: #0f7a45;
            --danger: #b42318;
            --accent: #c2a15a;
            --accent-soft: #f7efd9;
            --accent-ink: #5c4a1f;
            --top: #2c2a26;
        }
        body.theme-cutter {
            --accent: #e0892a;
            --accent-soft: #fff1de;
            --accent-ink: #7a4208;
            --top: linear-gradient(135deg, #2c2a26 0%, #5a3d1a 100%);
        }
        body.theme-stitcher {
            --accent: #1f8a7a;
            --accent-soft: #e5f7f4;
            --accent-ink: #0f5248;
            --top: linear-gradient(135deg, #2c2a26 0%, #154f48 100%);
        }
        body.theme-checker {
            --accent: #2f6fed;
            --accent-soft: #eaf1ff;
            --accent-ink: #1a3f9c;
            --top: linear-gradient(135deg, #2c2a26 0%, #1e3a7a 100%);
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Outfit", Arial, Helvetica, sans-serif;
            background:
                radial-gradient(ellipse 90% 50% at 10% -10%, rgba(194,161,90,.18), transparent 55%),
                radial-gradient(ellipse 70% 40% at 100% 0%, rgba(47,111,237,.08), transparent 50%),
                var(--bg);
            color: var(--ink);
            font-size: 17px;
            line-height: 1.45;
            min-height: 100vh;
        }
        .topbar {
            background: var(--top);
            color: #fff;
            padding: 16px 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 10;
            box-shadow: 0 8px 24px rgba(0,0,0,.18);
        }
        .topbar h1 { margin: 0; font-size: 20px; font-weight: 700; letter-spacing: .01em; }
        .topbar-user { text-align: right; }
        .topbar-user .name { display: block; font-size: 14px; font-weight: 600; }
        .topbar a {
            color: #fff;
            text-decoration: none;
            font-size: 13px;
            opacity: .9;
            border: 1px solid rgba(255,255,255,.35);
            padding: 5px 10px;
            border-radius: 999px;
            display: inline-block;
            margin-top: 4px;
        }
        .wrap { padding: 16px; max-width: 640px; margin: 0 auto 40px; }

        .hero-card {
            background: linear-gradient(145deg, var(--accent-soft), #fff 55%);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 18px;
            margin-bottom: 14px;
            box-shadow: 0 10px 24px rgba(44,42,38,.06);
        }
        .hero-card h2 { margin: 8px 0 4px; font-size: 26px; font-weight: 800; }
        .hero-card .muted { margin: 0; }

        .work-tabs {
            position: sticky;
            top: 72px;
            z-index: 8;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 7px;
            margin: 0 0 16px;
            padding: 7px;
            border: 1px solid rgba(230, 224, 212, .9);
            border-radius: 16px;
            background: rgba(255, 255, 255, .94);
            box-shadow: 0 8px 22px rgba(44, 42, 38, .1);
            backdrop-filter: blur(12px);
        }
        .work-tab {
            min-width: 0;
            padding: 10px 6px;
            border: 0;
            border-radius: 11px;
            color: var(--muted);
            background: transparent;
            font: inherit;
            font-size: 12px;
            font-weight: 750;
            cursor: pointer;
            transition: background .18s ease, color .18s ease, transform .18s ease;
        }
        .work-tab:active { transform: scale(.97); }
        .work-tab[aria-selected="true"] {
            color: var(--accent-ink);
            background: var(--accent-soft);
            box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--accent) 22%, transparent);
        }
        .work-tab span { display: block; }
        .work-tab-hint { margin-top: 2px; font-size: 10px; font-weight: 500; opacity: .75; }
        .work-tab-panel[hidden] { display: none !important; }
        .work-tab-panel { animation: work-panel-in .2s ease-out; }
        @keyframes work-panel-in {
            from { opacity: .6; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 12px;
            box-shadow: 0 6px 18px rgba(44,42,38,.05);
            position: relative;
            overflow: hidden;
        }
        .card.job-card { padding-left: 18px; }
        .card.job-card::before {
            content: "";
            position: absolute;
            left: 0; top: 0; bottom: 0;
            width: 6px;
            background: var(--accent);
        }
        .card h2, .card h3 { margin: 0 0 6px; font-size: 22px; font-weight: 750; }
        .muted { color: var(--muted); font-size: 14px; }

        .tag-row { display: flex; flex-wrap: wrap; gap: 8px; margin: 8px 0 10px; }
        .tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .02em;
            text-transform: uppercase;
        }
        .tag-role { background: var(--accent); color: #fff; }
        .tag-stage-cutter { background: #fff1de; color: #7a4208; border: 1px solid #f0c48a; }
        .tag-stage-stitcher { background: #e5f7f4; color: #0f5248; border: 1px solid #9ed9cf; }
        .tag-stage-checker { background: #eaf1ff; color: #1a3f9c; border: 1px solid #b7c9f5; }
        .tag-stage-done { background: #e8f6ee; color: #0f5132; border: 1px solid #b7e0c6; }
        .tag-bill { background: #2c2a26; color: #fff; }
        .tag-date { background: #f3efe7; color: #5c574f; border: 1px solid #ddd5c6; }
        .tag-customer { background: #fff; color: var(--ink); border: 1px solid var(--line); }
        .tag-price { background: #2c2a26; color: #f5d98a; }
        .tag-done { background: #0f7a45; color: #fff; }
        .tag-pending { background: #fff3cd; color: #664d03; border: 1px solid #ffe69c; }

        .meta-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 10px;
        }
        .meta-box {
            background: #faf8f4;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 10px 12px;
        }
        .meta-box span { display: block; font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; }
        .meta-box strong { font-size: 16px; }

        .btn {
            display: block;
            width: 100%;
            text-align: center;
            border: none;
            border-radius: 14px;
            padding: 16px;
            font-size: 18px;
            font-weight: 750;
            text-decoration: none;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--accent), color-mix(in srgb, var(--accent) 70%, #000));
            color: #fff;
            box-shadow: 0 8px 18px color-mix(in srgb, var(--accent) 35%, transparent);
        }
        .btn-dark { background: #2c2a26; color: #fff; }
        .btn-outline {
            background: #fff;
            border: 2px solid var(--line);
            color: var(--ink);
        }
        .btn-sm { padding: 12px; font-size: 15px; width: auto; display: inline-block; }

        .alert {
            background: #e8f6ee;
            border: 1px solid #b7e0c6;
            color: #0f5132;
            padding: 12px 14px;
            border-radius: 12px;
            margin-bottom: 12px;
            font-weight: 600;
        }
        .alert-danger {
            background: #fdecea;
            border-color: #f5c2c7;
            color: var(--danger);
        }

        label { display: block; font-weight: 700; margin: 14px 0 6px; font-size: 15px; }
        input, select, textarea {
            width: 100%;
            font-size: 17px;
            padding: 14px;
            border: 2px solid var(--line);
            border-radius: 12px;
            background: #fff;
            font-family: inherit;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent) 25%, transparent);
        }

        .img-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 8px;
        }
        .img-grid img {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: 12px;
            border: 1px solid var(--line);
            background: #fff;
        }

        .size-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 8px;
        }
        .size-item {
            background: linear-gradient(180deg, #fff, #faf7f1);
            border-radius: 12px;
            padding: 12px;
            border: 1px solid var(--line);
        }
        label.size-item { margin: 0; }
        .size-item span { display: block; color: var(--muted); font-size: 12px; text-transform: uppercase; letter-spacing: .03em; }
        .size-item strong { font-size: 18px; }
        .size-item input { margin-top: 6px; padding: 10px; font-size: 16px; }

        .section-title {
            margin: 20px 0 8px;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--muted);
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .section-title::after {
            content: "";
            flex: 1;
            height: 1px;
            background: var(--line);
        }

        .product-row {
            padding: 12px 0;
            border-bottom: 1px solid #f0ebe3;
            display: flex;
            justify-content: space-between;
            gap: 10px;
            align-items: flex-start;
        }
        .product-row:last-child { border-bottom: 0; padding-bottom: 0; }
        .product-row:first-child { padding-top: 0; }
        .qty-chip {
            background: var(--accent-soft);
            color: var(--accent-ink);
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .work-log {
            border-left: 4px solid var(--accent);
            padding-left: 14px;
        }
        .empty-state {
            text-align: center;
            padding: 28px 16px;
        }
        .empty-state .big {
            font-size: 42px;
            margin-bottom: 8px;
        }

        .steps {
            display: flex;
            gap: 6px;
            margin-top: 12px;
        }
        .step {
            flex: 1;
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            padding: 8px 4px;
            border-radius: 10px;
            background: #f3efe7;
            color: var(--muted);
            text-transform: uppercase;
        }
        .step.active {
            background: var(--accent);
            color: #fff;
        }
        .step.done {
            background: #e8f6ee;
            color: #0f5132;
        }
        @media (max-width: 420px) {
            .wrap { padding: 12px; }
            .work-tabs { top: 68px; gap: 4px; padding: 5px; }
            .work-tab { font-size: 11px; }
            .work-tab-hint { font-size: 9px; }
        }
    </style>
</head>
<body class="{{ $roleTheme }}">
    <div class="topbar">
        <div>
            <h1>@yield('title', 'My Jobs')</h1>
        </div>
        <div class="topbar-user">
            <span class="name">{{ auth()->user()->name }}</span>
            <a href="{{ url('logout') }}">Logout</a>
        </div>
    </div>
    <div class="wrap">
        @if(session('success'))
            <div class="alert">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        @yield('content')
    </div>
</body>
</html>
