<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Narx tekshirgich')</title>
    <style>
        :root {
            --bg: #f5f6f8; --panel: #fff; --text: #1d2330; --muted: #6b7280;
            --line: #e5e7eb; --accent: #2563eb; --accent-soft: #eff4ff;
            --ok: #15803d; --warn: #b45309; --danger: #b91c1c;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font: 14px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--bg); color: var(--text); }
        a { color: var(--accent); text-decoration: none; }
        a:hover { text-decoration: underline; }
        header { background: var(--panel); border-bottom: 1px solid var(--line); }
        .bar { max-width: 1600px; margin: 0 auto; padding: 10px 16px; display: flex; gap: 24px; align-items: center; }
        .brand { font-weight: 700; font-size: 16px; color: var(--text); }
        nav a { margin-right: 16px; color: var(--muted); }
        nav a.active { color: var(--accent); font-weight: 600; }
        main { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .panel { background: var(--panel); border: 1px solid var(--line); border-radius: 10px; }
        .filters { display: flex; gap: 10px; padding: 14px; flex-wrap: wrap; }
        input[type=text], select { padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px; font: inherit; background: #fff; }
        input[type=text] { flex: 1; min-width: 220px; }
        button { padding: 8px 16px; border: 0; border-radius: 8px; background: var(--accent); color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 9px 14px; text-align: left; border-top: 1px solid var(--line); vertical-align: top; }
        th { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); font-weight: 600; background: #fafbfc; }
        td.num, th.num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .muted { color: var(--muted); }
        .small { font-size: 12px; }
        .tag { display: inline-block; padding: 1px 8px; border-radius: 999px; background: var(--accent-soft); color: var(--accent); font-size: 12px; }
        .tag.warn { background: #fef3c7; color: var(--warn); }
        .tag.ok { background: #dcfce7; color: var(--ok); }
        .price { font-weight: 700; }
        .summary { padding: 12px 14px; color: var(--muted); border-top: 1px solid var(--line); display: flex; justify-content: space-between; align-items: center; }
        .pagination { display: flex; gap: 4px; list-style: none; margin: 0; padding: 0; }
        .pagination li > * { display: block; padding: 4px 10px; border: 1px solid var(--line); border-radius: 6px; }
        .pagination li.active > * { background: var(--accent); color: #fff; border-color: var(--accent); }
        .pagination li.disabled > * { color: #c0c4cc; }
        .error { padding: 20px; border-left: 4px solid var(--danger); }
        code { background: #f1f3f5; padding: 1px 5px; border-radius: 4px; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        h2 { font-size: 16px; margin: 0; padding: 14px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; margin-bottom: 16px; }
        .kv { padding: 14px; }
        .kv div { display: flex; justify-content: space-between; padding: 4px 0; border-bottom: 1px dashed var(--line); }
        .kv div:last-child { border-bottom: 0; }
    </style>
    @stack('head')
</head>
<body>
@unless(View::hasSection('bare'))
<header>
    <div class="bar">
        <a class="brand" href="{{ route('home') }}">Narx tekshirgich</a>
        <nav style="margin-left:auto">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Tekshirish</a>
            <a href="{{ route('prices.index') }}" class="{{ request()->routeIs('prices.*') ? 'active' : '' }}">Barcha narxlar</a>
            <a href="{{ route('settings.edit') }}" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}">Sozlamalar</a>
        </nav>
    </div>
</header>
@endunless
@yield('content')
@stack('scripts')
</body>
</html>
