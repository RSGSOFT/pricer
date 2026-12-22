@extends('layouts.app')

@section('title', __('ui.app_name'))

@push('head')
<style>
    /* Tuned for POS screens: 10" (1024x768, 1280x800) and 15" (1024x768, 1366x768, 1920x1080), touch. */
    .hero { background: linear-gradient(135deg, var(--hero1), var(--hero2)); padding: 16px 16px 18px; }
    .hero-inner, .layout { max-width: 1600px; margin: 0 auto; }
    .hero h1 { color: #ffffff; font-size: 17px; font-weight: 600; margin: 0 0 10px; opacity: .95; }
    .search { display: flex; background: var(--input); border-radius: 14px; box-shadow: 0 10px 30px rgba(15, 23, 42, .25); overflow: hidden; min-height: 60px; }
    .search .icon { display: flex; align-items: center; padding: 0 6px 0 18px; color: var(--muted); }
    .search input { background: transparent; color: var(--text); flex: 1; border: 0 !important; font-size: 24px; padding: 12px; outline: none; min-width: 0; border-radius: 0; }
    .search button { border-radius: 0; padding: 0 32px; font-size: 18px; min-width: 140px; }
    .chips { margin-top: 10px; display: flex; gap: 8px; flex-wrap: wrap; }
    .chips span { color: rgba(255,255,255,.85); background: rgba(255, 255, 255, .12); padding: 3px 10px; border-radius: 999px; font-size: 12px; }
    @media (max-height: 820px) { .hero h1, .chips { display: none; } .hero { padding: 12px 14px; } }

    /* The page is exactly one screen high and never scrolls; long lists scroll inside their own box. */
    html, body { height: 100%; overflow: hidden; }
    body { display: flex; flex-direction: column; height: 100vh; height: 100dvh; }
    body > header, .hero { flex: none; }

    .layout { flex: 1; min-height: 0; width: 100%; padding: 14px; display: grid; grid-template-columns: 300px 1fr; grid-template-rows: minmax(0, 1fr); gap: 14px; }
    .layout.single { grid-template-columns: 1fr; }
    @media (max-width: 1150px) { .layout { grid-template-columns: 250px 1fr; } }
    @media (max-width: 760px) { .layout { grid-template-columns: 1fr; grid-template-rows: minmax(0, 2fr) minmax(0, 3fr); } .layout.single { grid-template-rows: minmax(0, 1fr); } }
    .layout > .panel { min-height: 0; display: flex; flex-direction: column; overflow: hidden; }

    .results-head { flex: none; padding: 10px 14px; color: var(--muted); font-size: 12px; text-transform: uppercase; letter-spacing: .04em; border-bottom: 1px solid var(--line); }
    .results { flex: 1; min-height: 0; overflow: auto; -webkit-overflow-scrolling: touch; }
    .scroll { flex: 1; min-height: 0; overflow: auto; -webkit-overflow-scrolling: touch; }
    .result { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 14px; min-height: 56px; border-bottom: 1px solid var(--line); color: var(--text); }
    .result:hover { background: var(--soft); text-decoration: none; }
    .result.active { background: var(--accent-soft); box-shadow: inset 4px 0 0 var(--accent); }
    .result .rn { font-weight: 500; line-height: 1.3; }
    .result .rm { font-size: 12px; color: var(--muted); }
    .result .rp { font-weight: 700; white-space: nowrap; font-variant-numeric: tabular-nums; }

    .card { padding: clamp(14px, 2vw, 24px); flex: 1; min-height: 0; display: flex; flex-direction: column; }
    .card > * { flex: none; }
    .card > .scroll { flex: 1; margin: 0 -4px; padding: 0 4px; }
    .card .group { color: var(--muted); font-size: 14px; }
    .card .name { font-size: clamp(20px, min(2.6vw, 4vh), 34px); font-weight: 700; line-height: 1.2; margin: 2px 0 14px; }
    .tiles { display: grid; grid-template-columns: 1fr; gap: 12px; margin-bottom: 16px; }
    .tile { border-radius: 16px; padding: 14px 20px; }
    .tile .label { font-size: 12px; text-transform: uppercase; letter-spacing: .06em; opacity: .85; }
    .tile .value { font-weight: 800; line-height: 1.05; font-variant-numeric: tabular-nums; }
    .tile .unit { font-weight: 700; opacity: .85; }
    .tile .sub { font-size: 14px; opacity: .9; }

    /* The price is the hero of the screen. Sized by width and height so it fits 1024x768 without scrolling. */
    .tile.price { text-align: center; background: linear-gradient(135deg, var(--price1), var(--price2)); color: var(--price-text); padding: clamp(14px, 2.2vh, 26px) clamp(18px, 2.5vw, 34px); box-shadow: 0 12px 30px rgba(0, 0, 0, .18); }
    .tile.price .label { font-size: clamp(13px, 1.4vw, 17px); }
    .tile.price .value { display: flex; flex-wrap: wrap; justify-content: center; align-items: baseline; column-gap: .25em; margin-top: 2px; }
    /* The second limit keeps a long price inside the tile: --side is the width taken by everything beside it. */
    .layout { --side: 430px; } .layout.single { --side: 130px; }
    @media (max-width: 1150px) { .layout { --side: 370px; } }
    @media (max-width: 760px) { .layout, .layout.single { --side: 100px; } }
    .tile.price .num { font-size: min(clamp(67px, min(10.8vw, 18vh), 180px), calc((100vw - var(--side)) / var(--chars) / .56)); letter-spacing: -.02em; white-space: nowrap; }
    .tile.price .unit { font-size: clamp(26px, min(3.4vw, 5.4vh), 53px); }
    .tile.price .sub { font-size: clamp(15px, 1.6vw, 20px); margin-top: 4px; }

    .tile.stock { background: var(--ok-bg); color: var(--ok); display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
    .tile.stock .value { font-size: clamp(24px, min(3vw, 5vh), 40px); }
    .tile.stock .unit { font-size: 18px; }
    .tile.stock .sub { margin-left: auto; font-size: 16px; font-weight: 600; }
    .tile.stock.out { background: var(--bad-bg); color: var(--bad); }

    .facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 16px; }
    @media (max-width: 560px) { .facts { grid-template-columns: 1fr; } }
    .fact { border: 1px solid var(--line); border-radius: 10px; padding: 8px 14px; }
    .fact .label { font-size: 12px; color: var(--muted); }
    .fact .value { font-size: clamp(16px, 1.6vw, 20px); font-weight: 600; font-variant-numeric: tabular-nums; word-break: break-all; }
    .gtins { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 4px; }
    .gtin { font-family: ui-monospace, Consolas, monospace; font-size: 16px; padding: 5px 10px; border-radius: 8px; background: var(--soft); border: 1px solid var(--line); }
    .gtin.hit { background: var(--accent-soft); border-color: var(--accent); color: var(--accent); }
    .section-title { font-size: 12px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; margin: 0 0 6px; }

    .empty { padding: 12vh 20px; text-align: center; color: var(--muted); font-size: 16px; }
    .empty .big { font-size: 26px; color: var(--text); font-weight: 700; margin-bottom: 6px; }

    /* Nothing found: fills the panel and is readable from a distance, like the price tile. */
    .not-found { flex: 1; min-height: 0; overflow: auto; display: flex; flex-direction: column; align-items: center; text-align: center; padding: 20px; }
    .not-found > :first-child { margin-top: auto; }
    .not-found > :last-child { margin-bottom: auto; }
    .nf-icon { flex: none; display: grid; place-items: center; width: clamp(88px, 20vh, 180px); height: clamp(88px, 20vh, 180px); border-radius: 50%; background: var(--bad-bg); color: var(--bad); }
    .nf-icon svg { width: 56%; height: 56%; }
    .nf-title { margin-top: 2.5vh; font-size: clamp(28px, min(4.4vw, 7vh), 64px); font-weight: 800; line-height: 1.15; }
    .nf-query { margin-top: 2vh; max-width: 100%; padding: 6px 18px; border: 1px solid var(--line); border-radius: 10px; background: var(--soft); font-size: clamp(18px, min(2.4vw, 4vh), 32px); font-weight: 600; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    .nf-text { margin-top: 2vh; color: var(--muted); font-size: clamp(16px, min(2vw, 3.4vh), 26px); }
</style>
@endpush

@push('head')
<style>
    .checker { flex: 1; min-height: 0; display: flex; flex-direction: column; }
    .checker > .hero { flex: none; }
    .empty.err { color: var(--danger); }
    .empty.err code { word-break: break-all; }
    .layout.loading { opacity: .6; transition: opacity .15s .15s; }
    /* Thin bar under the search box that runs down until the screen clears itself. */
    .timer { flex: none; height: 4px; background: transparent; }
    .timer-bar { height: 100%; width: 0; background: var(--price2); }
    .timer-bar.run { animation: drain linear forwards; }
    @keyframes drain { from { width: 100%; } to { width: 0; } }
</style>
@livewireStyles
@endpush

@section('content')
@livewire('price-checker')
@endsection

@push('scripts')
@livewireScripts
<script>
    (function () {
        var timer = null;

        function root() { return document.getElementById('checker'); }
        function input() { return document.getElementById('q'); }

        // Keep the scanner input focused.
        function focusInput() {
            var el = input();
            if (el && document.activeElement !== el) { el.focus(); }
        }

        // Clear the screen N seconds after the last scan or touch (0 = never).
        function restartTimer() {
            clearTimeout(timer);
            var r = root(), bar = document.getElementById('timer-bar');
            if (!r) { return; }
            var secs = parseInt(r.getAttribute('data-clear-after'), 10) || 0;
            var filled = r.getAttribute('data-filled') === '1';
            bar.classList.remove('run');
            if (!secs || !filled) { return; }
            void bar.offsetWidth; // restart the CSS animation
            bar.style.animationDuration = secs + 's';
            bar.classList.add('run');
            timer = setTimeout(function () {
                var el = input();
                if (el) { el.value = ''; }
                Livewire.find(r.getAttribute('wire:id')).call('clear');
            }, secs * 1000);
        }

        document.addEventListener('livewire:load', function () {
            focusInput();
            restartTimer();
            Livewire.hook('message.processed', function () { focusInput(); restartTimer(); });
        });

        // The scan is on its way to the server: empty the field for the next one.
        // Runs after Livewire's own submit handler has read the value.
        document.addEventListener('submit', function (e) {
            if (window.Livewire && e.target.contains(input())) { input().value = ''; }
        });

        document.addEventListener('keydown', function (e) {
            var el = input();
            if (el && document.activeElement !== el && e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                el.value = '';
                el.focus();
            }
        });
        // Any touch or click counts as activity and postpones the clearing.
        document.addEventListener('pointerdown', function () { if (timer) { restartTimer(); } });
    })();
</script>
@endpush
