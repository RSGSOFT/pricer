<!DOCTYPE html>
<html lang="{{ \App\Support\Appearance::HTML_LANG[app()->getLocale()] ?? app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('ui.app_name'))</title>
    <style>
        {!! \App\Support\Appearance::css() !!}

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
        input[type=text], select { padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px; font: inherit; background: var(--input); color: var(--text); }
        input[type=text] { flex: 1; min-width: 220px; }
        button { padding: 8px 16px; border: 0; border-radius: 8px; background: var(--accent); color: var(--on-accent); font: inherit; font-weight: 600; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 9px 14px; text-align: left; border-top: 1px solid var(--line); vertical-align: top; }
        th { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); font-weight: 600; background: var(--th); }
        td.num, th.num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .muted { color: var(--muted); }
        .small { font-size: 12px; }
        .tag { display: inline-block; padding: 1px 8px; border-radius: 999px; background: var(--accent-soft); color: var(--accent); font-size: 12px; }
        .tag.warn { background: var(--warn-bg); color: var(--warn); }
        .tag.ok { background: var(--ok-bg); color: var(--ok); }
        .price { font-weight: 700; }
        .summary { padding: 12px 14px; color: var(--muted); border-top: 1px solid var(--line); display: flex; justify-content: space-between; align-items: center; }
        .pagination { display: flex; gap: 4px; list-style: none; margin: 0; padding: 0; }
        .pagination li > * { display: block; padding: 4px 10px; border: 1px solid var(--line); border-radius: 6px; }
        .pagination li.active > * { background: var(--accent); color: var(--on-accent); border-color: var(--accent); }
        .pagination li.disabled > * { color: var(--muted); opacity: .5; }
        .error { padding: 20px; border-left: 4px solid var(--danger); }
        code { background: var(--soft); padding: 1px 5px; border-radius: 4px; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        h2 { font-size: 16px; margin: 0; padding: 14px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; margin-bottom: 16px; }
        .kv { padding: 14px; }
        .kv div { display: flex; justify-content: space-between; padding: 4px 0; border-bottom: 1px dashed var(--line); }
        .kv div:last-child { border-bottom: 0; }
        .fs-btn { display: inline-flex; align-items: center; gap: 8px; min-height: 40px; padding: 6px 14px; background: var(--accent-soft); color: var(--accent); }
        .fs-btn .fs-out, .fs-on .fs-btn .fs-in { display: none; }
        .fs-on .fs-btn .fs-out { display: inline; }
    </style>
    @stack('head')
</head>
<body>
@unless(View::hasSection('bare'))
<header>
    <div class="bar">
        <a class="brand" href="{{ route('home') }}">{{ __('ui.app_name') }}</a>
        <nav style="margin-left:auto">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">{{ __('ui.nav_check') }}</a>
            <a href="{{ route('prices.index') }}" class="{{ request()->routeIs('prices.*') ? 'active' : '' }}">{{ __('ui.nav_all') }}</a>
            <a href="{{ route('settings.edit') }}" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}">{{ __('ui.nav_settings') }}</a>
        </nav>
        <button type="button" class="fs-btn" id="fs-btn" title="{{ __('ui.fullscreen') }} (F11)">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path class="fs-in" d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/><path class="fs-out" d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/></svg>
            <span id="fs-label" data-on="{{ __('ui.fullscreen_exit') }}" data-off="{{ __('ui.fullscreen') }}">{{ __('ui.fullscreen') }}</span>
        </button>
    </div>
</header>
@endunless
@yield('content')
@stack('scripts')
<script>
    // Full-screen toggle (for when the browser is not started in kiosk mode).
    (function () {
        var btn = document.getElementById('fs-btn'), label = document.getElementById('fs-label');
        if (!btn) { return; }
        var de = document.documentElement;
        var req = de.requestFullscreen || de.webkitRequestFullscreen;
        if (!req) { btn.style.display = 'none'; return; }
        function isFull() { return !!(document.fullscreenElement || document.webkitFullscreenElement); }
        function sync() {
            document.body.classList.toggle('fs-on', isFull());
            label.textContent = label.getAttribute(isFull() ? 'data-on' : 'data-off');
        }
        btn.addEventListener('click', function () {
            if (isFull()) { (document.exitFullscreen || document.webkitExitFullscreen).call(document); }
            else { var p = req.call(de); if (p && p.catch) { p.catch(function () {}); } }
            var q = document.getElementById('q'); if (q) { q.focus(); }
        });
        document.addEventListener('fullscreenchange', sync);
        document.addEventListener('webkitfullscreenchange', sync);
        sync();
    })();
</script>
</body>
</html>
