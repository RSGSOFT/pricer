@php $hasList = count($results) > 1; @endphp
<div class="checker" id="checker" data-clear-after="{{ $clearAfter }}" data-filled="{{ ($q !== '' || $item) ? 1 : 0 }}">
    <section class="hero">
        <div class="hero-inner">
            <h1>Narxni bilish uchun skanerlang yoki kiriting</h1>
            <form class="search" method="get" action="{{ route('home') }}" wire:submit.prevent="search">
                <span class="icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 5v14M7 5v14M11 5v14M14 5v14M18 5v14M21 5v14"/></svg>
                </span>
                <input type="text" name="q" id="q" wire:model.defer="q" placeholder="GTIN, nomi, kodi yoki narxi" autocomplete="off" autofocus>
                <button type="submit">Tekshirish</button>
            </form>
            <div class="chips"><span>GTIN / shtrixkod</span><span>Nomi</span><span>Kodi</span><span>Artikul</span><span>Narxi</span></div>
        </div>
    </section>

    <div class="timer" wire:ignore><div class="timer-bar" id="timer-bar"></div></div>

    <div class="layout {{ $hasList ? '' : 'single' }}" wire:loading.class="loading">
        @if($hasList)
            <aside class="panel">
                <div class="results-head">{{ count($results) }}{{ count($results) >= 50 ? '+' : '' }} ta natija</div>
                <div class="results">
                    @foreach($results as $r)
                        <a class="result {{ $item && (int) $item['id'] === (int) $r['id'] ? 'active' : '' }}"
                           href="{{ route('home', ['q' => $q, 'id' => $r['id']]) }}"
                           wire:click.prevent="select({{ (int) $r['id'] }})" wire:key="r{{ $r['id'] }}">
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
            @if($error)
                <div class="empty err">
                    <div class="big">Frontol bazasini o'qib bo'lmadi</div>
                    <p><code>{{ $error }}</code></p>
                    Baza yo'li, foydalanuvchi va parolni <a href="{{ route('settings.edit') }}">Sozlamalar</a> sahifasida tekshiring.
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

                    <div class="scroll">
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
</div>
