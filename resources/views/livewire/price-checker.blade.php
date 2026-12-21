@php $hasList = count($results) > 1; @endphp
<div class="checker" id="checker" data-clear-after="{{ $clearAfter }}" data-filled="{{ ($q !== '' || $item) ? 1 : 0 }}">
    <section class="hero">
        <div class="hero-inner">
            <h1>{{ __('ui.scan_title') }}</h1>
            <form class="search" method="get" action="{{ route('home') }}" wire:submit.prevent="search($event.target.q.value)">
                <span class="icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 5v14M7 5v14M11 5v14M14 5v14M18 5v14M21 5v14"/></svg>
                </span>
                <input type="text" name="q" id="q" wire:ignore placeholder="{{ __('ui.search_placeholder') }}" autocomplete="off" autofocus>
                <button type="submit">{{ __('ui.nav_check') }}</button>
            </form>
            <div class="chips"><span>{{ __('ui.chip_gtin') }}</span><span>{{ __('ui.chip_name') }}</span><span>{{ __('ui.chip_code') }}</span><span>{{ __('ui.chip_article') }}</span><span>{{ __('ui.chip_price') }}</span></div>
        </div>
    </section>

    <div class="timer" wire:ignore><div class="timer-bar" id="timer-bar"></div></div>

    <div class="layout {{ $hasList ? '' : 'single' }}" wire:loading.class="loading">
        @if($hasList)
            <aside class="panel">
                <div class="results-head">{{ __('ui.results_count', ['count' => count($results) . (count($results) >= 50 ? '+' : '')]) }}</div>
                <div class="results">
                    @foreach($results as $r)
                        <a class="result {{ $item && (int) $item['id'] === (int) $r['id'] ? 'active' : '' }}"
                           href="{{ route('home', ['q' => $q, 'id' => $r['id']]) }}"
                           wire:click.prevent="select({{ (int) $r['id'] }})" wire:key="r{{ $r['id'] }}">
                            <div>
                                <div class="rn">{{ $r['name'] }}</div>
                                <div class="rm">{{ __('ui.code_short') }} {{ $r['code'] }}@if($r['mark']) · {{ $r['mark'] }}@endif @if($showQty) · {{ __('ui.stock_short') }} {{ \App\Support\Price::qty($r['stock']) }}@endif </div>
                            </div>
                            <div class="rp">{{ \App\Support\Price::format($r['price']) }}</div>
                        </a>
                    @endforeach
                </div>
            </aside>
        @endif

        <div class="panel">
            @if($error)
                <div class="empty err">
                    <div class="big">{{ __('ui.db_error_title') }}</div>
                    <p><code>{{ $error }}</code></p>
                    {{ __('ui.db_error_hint') }} <a href="{{ route('settings.edit') }}">{{ __('ui.nav_settings') }}</a>
                </div>
            @elseif($item)
                @php
                    $weighted = ((int) $item['flags'] & 1) === 1;
                    $stock = (float) $item['stock'];
                    $variants = array_values(array_filter($item['variants'], function ($v) { return $v['label']; }));
                    $scheduled = [];
                    foreach ($item['variants'] as $v) {
                        foreach ($v['history'] as $h) {
                            if (!(int) $h['in_effect']) { $scheduled[] = $h + ['label' => $v['label']]; }
                        }
                    }
                @endphp
                <div class="card">
                    <div class="group">{{ $item['group_name'] ?: __('ui.no_group') }}</div>
                    <div class="name">{{ $item['name'] }}</div>
                    @if(!empty($item['scanned_variant']))
                        <div class="group" style="margin:-14px 0 18px">{{ __('ui.variant') }}: <b>{{ $item['scanned_variant'] }}</b></div>
                    @endif

                    <div class="tiles">
                        <div class="tile price" style="--chars:{{ mb_strlen(\App\Support\Price::format($item['price'])) }}">
                            <div class="label">{{ __('ui.price') }}</div>
                            <div class="value"><span class="num">{{ \App\Support\Price::format($item['price']) }}</span>
                                <span class="unit">{{ \App\Support\Price::currency() }}{{ $weighted ? ' / ' . __('ui.unit_kg') : '' }}</span></div>
                            @if(($item['scanned_factor'] ?? 1) != 1)
                                <div class="sub">{{ __('ui.pack_of', ['n' => \App\Support\Price::qty($item['scanned_factor'])]) }}
                                    {{ \App\Support\Price::format($item['price'] * $item['scanned_factor']) }}</div>
                            @endif
                        </div>
                        @if($showQty)
                        <div class="tile stock {{ $stock > 0 ? '' : 'out' }}">
                            <div class="label">{{ __('ui.stock') }}</div>
                            <div class="value">{{ \App\Support\Price::qty($stock) }} <span class="unit">{{ $weighted ? __('ui.unit_kg') : __('ui.unit_pcs') }}</span></div>
                            <div class="sub">{{ $stock > 0 ? __('ui.in_stock') : __('ui.out_of_stock') }}</div>
                        </div>
                        @endif
                    </div>

                    <div class="facts">
                        <div class="fact"><div class="label">{{ __('ui.code') }}</div><div class="value">{{ $item['code'] }}</div></div>
                        <div class="fact"><div class="label">{{ __('ui.article') }}</div><div class="value">{{ $item['mark'] ?: '—' }}</div></div>
                        @if($showMinPrice)
                        <div class="fact"><div class="label">{{ __('ui.min_price') }}</div><div class="value">{{ \App\Support\Price::format($item['minprice']) }}</div></div>
                        @endif
                    </div>

                    <div class="scroll">
                        <div class="section-title">{{ __('ui.barcodes') }}</div>
                        <div class="gtins" style="margin-bottom:22px">
                            @forelse($item['barcodes'] as $bc)
                                <span class="gtin {{ $bc === ($item['scanned_barcode'] ?? $q) ? 'hit' : '' }}">{{ $bc }}</span>
                            @empty
                                <span class="muted">{{ __('ui.no_barcodes') }}</span>
                            @endforelse
                        </div>

                        @if($variants)
                            <div class="section-title">{{ __('ui.variants') }}</div>
                            <table style="margin-bottom:22px">
                                <thead><tr><th>{{ __('ui.variant') }}</th><th class="num">{{ __('ui.price') }}</th>@if($showQty)<th class="num">{{ __('ui.stock') }}</th>@endif</tr></thead>
                                <tbody>
                                @foreach($variants as $v)
                                    <tr>
                                        <td>{{ $v['label'] }}</td>
                                        <td class="num price">{{ \App\Support\Price::format($v['price']) }}</td>
                                        @if($showQty)<td class="num">{{ \App\Support\Price::qty($v['stock']) }}</td>@endif
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        @endif

                        @if($scheduled)
                            <div class="section-title">{{ __('ui.scheduled') }}</div>
                            <table>
                                <thead><tr><th>{{ __('ui.from_date') }}</th><th>{{ __('ui.variant') }}</th><th class="num">{{ __('ui.new_price') }}</th></tr></thead>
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
                </div>
            @elseif($q !== '' && !$results)
                <div class="empty">
                    <div class="big">{{ __('ui.not_found') }}</div>
                    {{ __('ui.not_found_text', ['q' => $q]) }}
                </div>
            @elseif($hasList)
                <div class="empty">
                    <div class="big">{{ __('ui.found_n', ['count' => count($results)]) }}</div>
                    {{ __('ui.pick_one') }}
                </div>
            @else
                <div class="empty">
                    <div class="big">{{ __('ui.ready') }}</div>
                    {{ __('ui.ready_text') }}
                </div>
            @endif
        </div>
    </div>
</div>
