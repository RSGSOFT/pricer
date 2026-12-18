@extends('layouts.app')

@section('content')
<main>
    <div class="panel">
        <form class="filters" method="get" action="{{ route('prices.index') }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Nomi, artikul, kod yoki shtrixkod" autofocus>
            <select name="group">
                <option value="">Barcha guruhlar</option>
                @foreach($groups as $g)
                    <option value="{{ $g['id'] }}" @if($groupId == $g['id']) selected @endif>
                        {{ str_repeat('— ', max(0, (int) $g['hierlevel'] - 1)) }}{{ $g['name'] }}
                    </option>
                @endforeach
            </select>
            <button type="submit">Qidirish</button>
        </form>

        <table>
            <thead>
            <tr>
                <th>Kodi</th>
                <th>Nomi</th>
                <th>Artikul</th>
                <th>Shtrixkodlar</th>
                <th>Guruh</th>
                <th class="num">Narxi, {{ \App\Support\Price::currency() }}</th>
                <th class="num">Keyingi o'zgarish</th>
            </tr>
            </thead>
            <tbody>
            @forelse($wares as $w)
                <tr>
                    <td class="muted">{{ $w['code'] }}</td>
                    <td><a href="{{ route('home', ['id' => $w['id']]) }}">{{ $w['name'] }}</a></td>
                    <td class="muted">{{ $w['mark'] }}</td>
                    <td class="small">
                        {{ implode(', ', array_slice($w['barcodes'], 0, 3)) }}
                        @if(count($w['barcodes']) > 3) <span class="muted">+{{ count($w['barcodes']) - 3 }}</span> @endif
                    </td>
                    <td class="muted small">{{ $w['group_name'] }}</td>
                    <td class="num price">{{ \App\Support\Price::format($w['price']) }}</td>
                    <td class="num small">
                        @if($w['next_price'] !== null)
                            <span class="tag warn">{{ \App\Support\Price::format($w['next_price']) }}</span>
                            <div class="muted">{{ \App\Support\Price::date($w['next_price_at']) }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted" style="padding:24px; text-align:center">Tovar topilmadi.</td></tr>
            @endforelse
            </tbody>
        </table>

        <div class="summary">
            <span>{{ number_format($wares->total(), 0, '.', ' ') }} ta tovar</span>
            {{ $wares->onEachSide(1)->links('prices.pagination') }}
        </div>
    </div>
</main>
@endsection
