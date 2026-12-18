@extends('layouts.app')

@section('title', 'Narx tekshirgich')

@push('head')
<style>
    /* Tuned for POS screens: 10" (1024x768, 1280x800) and 15" (1024x768, 1366x768, 1920x1080), touch. */
    .hero { background: linear-gradient(135deg, #1e3a8a, #2563eb); padding: 16px 16px 18px; }
    .hero-inner, .layout { max-width: 1600px; margin: 0 auto; }
    .hero h1 { color: #fff; font-size: 17px; font-weight: 600; margin: 0 0 10px; opacity: .95; }
    .search { display: flex; background: #fff; border-radius: 14px; box-shadow: 0 10px 30px rgba(15, 23, 42, .25); overflow: hidden; min-height: 60px; }
    .search .icon { display: flex; align-items: center; padding: 0 6px 0 18px; color: var(--muted); }
    .search input { flex: 1; border: 0 !important; font-size: 24px; padding: 12px; outline: none; min-width: 0; border-radius: 0; }
    .search button { border-radius: 0; padding: 0 32px; font-size: 18px; min-width: 140px; }
    .chips { margin-top: 10px; display: flex; gap: 8px; flex-wrap: wrap; }
    .chips span { color: #dbeafe; background: rgba(255, 255, 255, .12); padding: 3px 10px; border-radius: 999px; font-size: 12px; }
    @media (max-height: 820px) { .hero h1, .chips { display: none; } .hero { padding: 12px 14px; } }

    .layout { padding: 14px; display: grid; grid-template-columns: 300px 1fr; gap: 14px; align-items: start; }
    .layout.single { grid-template-columns: 1fr; }
    @media (max-width: 1150px) { .layout { grid-template-columns: 250px 1fr; } }
    @media (max-width: 760px) { .layout { grid-template-columns: 1fr; } }

    .results-head { padding: 10px 14px; color: var(--muted); font-size: 12px; text-transform: uppercase; letter-spacing: .04em; border-bottom: 1px solid var(--line); }
    .results { max-height: calc(100vh - 190px); overflow: auto; -webkit-overflow-scrolling: touch; }
    .result { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 14px; min-height: 56px; border-bottom: 1px solid var(--line); color: var(--text); }
    .result:hover { background: #f8fafc; text-decoration: none; }
    .result.active { background: var(--accent-soft); box-shadow: inset 4px 0 0 var(--accent); }
    .result .rn { font-weight: 500; line-height: 1.3; }
    .result .rm { font-size: 12px; color: var(--muted); }
    .result .rp { font-weight: 700; white-space: nowrap; font-variant-numeric: tabular-nums; }

    .card { padding: clamp(14px, 2vw, 24px); }
    .card .group { color: var(--muted); font-size: 14px; }
    .card .name { font-size: clamp(20px, min(2.6vw, 4vh), 34px); font-weight: 700; line-height: 1.2; margin: 2px 0 14px; }
    .tiles { display: grid; grid-template-columns: 1fr; gap: 12px; margin-bottom: 16px; }
    .tile { border-radius: 16px; padding: 14px 20px; }
    .tile .label { font-size: 12px; text-transform: uppercase; letter-spacing: .06em; opacity: .85; }
    .tile .value { font-weight: 800; line-height: 1.05; font-variant-numeric: tabular-nums; }
    .tile .unit { font-weight: 700; opacity: .85; }
    .tile .sub { font-size: 14px; opacity: .9; }

    /* The price is the hero of the screen. Sized by width and height so it fits 1024x768 without scrolling. */
    .tile.price { background: linear-gradient(135deg, #1d4ed8, #2563eb); color: #fff; padding: clamp(14px, 2.2vh, 26px) clamp(18px, 2.5vw, 34px); box-shadow: 0 12px 30px rgba(37, 99, 235, .3); }
    .tile.price .label { font-size: clamp(13px, 1.4vw, 17px); }
    .tile.price .value { display: flex; flex-wrap: wrap; align-items: baseline; column-gap: .25em; margin-top: 2px; }
    .tile.price .num { font-size: clamp(56px, min(9vw, 15vh), 150px); letter-spacing: -.02em; white-space: nowrap; }
    .tile.price .unit { font-size: clamp(22px, min(2.8vw, 4.5vh), 44px); }
    .tile.price .sub { font-size: clamp(15px, 1.6vw, 20px); margin-top: 4px; }

    .tile.stock { background: #ecfdf5; color: #065f46; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
    .tile.stock .value { font-size: clamp(24px, min(3vw, 5vh), 40px); }
    .tile.stock .unit { font-size: 18px; }
    .tile.stock .sub { margin-left: auto; font-size: 16px; font-weight: 600; }
    .tile.stock.out { background: #fef2f2; color: #991b1b; }

    .facts { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 16px; }
    @media (max-width: 560px) { .facts { grid-template-columns: 1fr; } }
    .fact { border: 1px solid var(--line); border-radius: 10px; padding: 8px 14px; }
    .fact .label { font-size: 12px; color: var(--muted); }
    .fact .value { font-size: clamp(16px, 1.6vw, 20px); font-weight: 600; font-variant-numeric: tabular-nums; word-break: break-all; }
    .gtins { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 4px; }
    .gtin { font-family: ui-monospace, Consolas, monospace; font-size: 16px; padding: 5px 10px; border-radius: 8px; background: #f1f5f9; border: 1px solid var(--line); }
    .gtin.hit { background: var(--accent-soft); border-color: var(--accent); color: var(--accent); }
    .section-title { font-size: 12px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; margin: 0 0 6px; }

    .empty { padding: 12vh 20px; text-align: center; color: var(--muted); font-size: 16px; }
    .empty .big { font-size: 26px; color: var(--text); font-weight: 700; margin-bottom: 6px; }
</style>
@endpush

@section('content')
<section class="hero">
    <div class="hero-inner">
        <h1>Narxni bilish uchun skanerlang yoki kiriting</h1>
        <form class="search" method="get" action="{{ route('home') }}">
            <span class="icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 5v14M7 5v14M11 5v14M14 5v14M18 5v14M21 5v14"/></svg>
            </span>
            <input type="text" name="q" id="q" value="{{ $q }}" placeholder="GTIN, nomi, kodi yoki narxi" autocomplete="off" autofocus>
            <button type="submit">Tekshirish</button>
        </form>
        <div class="chips"><span>GTIN / shtrixkod</span><span>Nomi</span><span>Kodi</span><span>Artikul</span><span>Narxi</span></div>
    </div>
</section>

@php $hasList = count($results) > 1; @endphp

<div class="layout {{ $hasList ? '' : 'single' }}">
    @if($hasList)
        <aside class="panel">
            <div class="results-head">{{ count($results) }}{{ count($results) >= 50 ? '+' : '' }} ta natija</div>
            <div class="results">
                @foreach($results as $r)
                    <a class="result {{ $item && (int) $item['id'] === (int) $r['id'] ? 'active' : '' }}"
                       href="{{ route('home', ['q' => $q, 'id' => $r['id']]) }}">
                        <div>
                            <div class="rn">{{ $r['name'] }}</div>
                            <div class="rm">Kod {{ $r['code'] }}@if($r['mark']) · {{ $r['mark'] }}@endif · qoldiq {{ \App\Support\Price::qty($r['stock']) }}</div>
                        </div>
                        <div class="rp">{{ \App\Support\Price::format($r['price']) }}</div>
                    </a>
                @endforeach
            </div>
        </aside>
    @endif

    <div class="panel">
        @if($item)
            @php
                $weighted = ((int) $item['flags'] & 1) === 1;
                $stock = (float) $item['stock'];
                $variants = array_values(array_filter($item['variants'], function ($v) { return $v['label']; }));
            @endphp
            <div class="card">
                <div class="group">{{ $item['group_name'] ?: 'Guruhsiz' }}</div>
                <div class="name">{{ $item['name'] }}</div>
                @if(!empty($item['scanned_variant']))
                    <div class="group" style="margin:-14px 0 18px">Variant: <b>{{ $item['scanned_variant'] }}</b></div>
                @endif

                <div class="tiles">
                    <div class="tile price">
                        <div class="label">Narxi</div>
                        <div class="value"><span class="num">{{ \App\Support\Price::format($item['price']) }}</span>
                            <span class="unit">{{ \App\Support\Price::currency() }}{{ $weighted ? ' / kg' : '' }}</span></div>
                        @if(($item['scanned_factor'] ?? 1) != 1)
                            <div class="sub">{{ \App\Support\Price::qty($item['scanned_factor']) }} donali qadoq:
                                {{ \App\Support\Price::format($item['price'] * $item['scanned_factor']) }}</div>
                        @endif
                    </div>
                    <div class="tile stock {{ $stock > 0 ? '' : 'out' }}">
                        <div class="label">Qoldiq</div>
                        <div class="value">{{ \App\Support\Price::qty($stock) }} <span class="unit">{{ $weighted ? 'kg' : 'dona' }}</span></div>
                        <div class="sub">{{ $stock > 0 ? 'Mavjud' : 'Qolmagan' }}</div>
                    </div>
                </div>

                <div class="facts">
                    <div class="fact"><div class="label">Kodi</div><div class="value">{{ $item['code'] }}</div></div>
                    <div class="fact"><div class="label">Artikul</div><div class="value">{{ $item['mark'] ?: '—' }}</div></div>
                    <div class="fact"><div class="label">Minimal narx</div><div class="value">{{ \App\Support\Price::format($item['minprice']) }}</div></div>
                </div>

                <div class="section-title">GTIN / shtrixkodlar</div>
                <div class="gtins" style="margin-bottom:22px">
                    @forelse($item['barcodes'] as $bc)
                        <span class="gtin {{ $bc === $q ? 'hit' : '' }}">{{ $bc }}</span>
                    @empty
                        <span class="muted">Shtrixkod yo'q</span>
                    @endforelse
                </div>

                @if($variants)
                    <div class="section-title">Variantlar</div>
                    <table style="margin-bottom:22px">
                        <thead><tr><th>Variant</th><th class="num">Narxi</th><th class="num">Qoldiq</th></tr></thead>
                        <tbody>
                        @foreach($variants as $v)
                            <tr>
                                <td>{{ $v['label'] }}</td>
                                <td class="num price">{{ \App\Support\Price::format($v['price']) }}</td>
                                <td class="num">{{ \App\Support\Price::qty($v['stock']) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif

                @php
                    $scheduled = [];
                    foreach ($item['variants'] as $v) {
                        foreach ($v['history'] as $h) {
                            if (!(int) $h['in_effect']) { $scheduled[] = $h + ['label' => $v['label']]; }
                        }
                    }
                @endphp
                @if($scheduled)
                    <div class="section-title">Rejalashtirilgan narx o'zgarishlari</div>
                    <table>
                        <thead><tr><th>Sanadan</th><th>Variant</th><th class="num">Yangi narx</th></tr></thead>
                        <tbody>
                        @foreach($scheduled as $h)
                            <tr>
                                <td>{{ \App\Support\Price::date($h['actdatetime']) }}</td>
                                <td class="muted">{{ $h['label'] ?: '—' }}</td>
                                <td class="num price">{{ \App\Support\Price::format($h['price']) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @elseif($q !== '' && !$results)
            <div class="empty">
                <div class="big">Hech narsa topilmadi</div>
                <b>{{ $q }}</b> bo'yicha GTIN, nomi, kodi, artikuli yoki narxi mos keladigan tovar yo'q.
            </div>
        @elseif($hasList)
            <div class="empty">
                <div class="big">{{ count($results) }} ta tovar topildi</div>
                Ro'yxatdan birini tanlang.
            </div>
        @else
            <div class="empty">
                <div class="big">Skanerlashga tayyor</div>
                Shtrixkodni skanerlang yoki yuqoriga GTIN, nom, kod yoki narxni kiriting.
            </div>
        @endif
    </div>
</div>

<script>
    // Keep the scanner input focused; select its text so the next scan replaces it.
    (function () {
        var input = document.getElementById('q');
        input.select();
        document.addEventListener('keydown', function (e) {
            if (document.activeElement !== input && e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                input.value = '';
                input.focus();
            }
        });
    })();
</script>
@endsection
