@extends('layouts.app')

@section('title', 'Sozlamalar — Narx tekshirgich')

@push('head')
<style>
    .form { max-width: 720px; }
    .form h2 { border-bottom: 1px solid var(--line); }
    .fields { padding: 14px; display: grid; grid-template-columns: 200px 1fr; gap: 12px 16px; align-items: center; }
    .fields label { color: var(--muted); }
    .fields input, .fields select { width: 100%; }
    .fields .hint { grid-column: 2; margin-top: -8px; font-size: 12px; color: var(--muted); }
    .actions { padding: 14px; border-top: 1px solid var(--line); display: flex; gap: 10px; }
    button.secondary { background: #fff; color: var(--accent); border: 1px solid var(--accent); }
    .notice { padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; max-width: 720px; }
    .notice.ok { background: #dcfce7; color: var(--ok); }
    .notice.bad { background: #fee2e2; color: var(--danger); word-break: break-word; }
    input[type=password], input[type=number] { padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px; font: inherit; }
</style>
@endpush

@section('content')
<main>
    <h1 style="margin-bottom:16px">Sozlamalar</h1>

    @if(session('saved'))
        <div class="notice ok">Sozlamalar saqlandi.</div>
    @endif
    @if(session('test'))
        <div class="notice {{ session('test')['ok'] ? 'ok' : 'bad' }}">{{ session('test')['message'] }}</div>
    @endif
    @if($errors->any())
        <div class="notice bad">{{ implode(' ', $errors->all()) }}</div>
    @endif

    <form method="post" action="{{ route('settings.update') }}" class="panel form">
        @csrf
        <h2>Frontol ma'lumotlar bazasi</h2>
        <div class="fields">
            <label for="host">Server (host)</label>
            <input type="text" id="host" name="host" value="{{ old('host', $settings['host']) }}" required>

            <label for="port">Port</label>
            <input type="number" id="port" name="port" value="{{ old('port', $settings['port']) }}" required>

            <label for="database">MAIN.GDB fayli yo'li</label>
            <input type="text" id="database" name="database" value="{{ old('database', $settings['database']) }}" placeholder="D:\bases\frontol\MAIN.GDB" required>
            <div class="hint">Firebird server ko'radigan yo'l, masalan C:\ATOL\Frontol6\DB\MAIN.GDB</div>

            <label for="username">Foydalanuvchi</label>
            <input type="text" id="username" name="username" value="{{ old('username', $settings['username']) }}" required>

            <label for="password">Parol</label>
            <input type="password" id="password" name="password" value="" autocomplete="new-password"
                   placeholder="{{ $settings['password'] !== '' ? 'Saqlangan — o‘zgartirmaslik uchun bo‘sh qoldiring' : 'O‘rnatilmagan' }}">

            <label for="charset">Ulanish kodirovkasi</label>
            <select id="charset" name="charset">
                @foreach(['UTF8', 'WIN1251'] as $cs)
                    <option value="{{ $cs }}" @if(old('charset', strtoupper($settings['charset'])) === $cs) selected @endif>{{ $cs }}</option>
                @endforeach
            </select>
        </div>

        <h2>Ko'rinish</h2>
        <div class="fields">
            <label for="currency">Valyuta</label>
            <input type="text" id="currency" name="currency" value="{{ old('currency', $settings['currency']) }}">

            <label for="price_decimals">Narxdagi kasr xonalari</label>
            <input type="number" id="price_decimals" name="price_decimals" min="0" max="4" value="{{ old('price_decimals', $settings['price_decimals']) }}">

            <label for="per_page">Sahifadagi qatorlar</label>
            <input type="number" id="per_page" name="per_page" min="10" max="500" value="{{ old('per_page', $settings['per_page']) }}">

            <label for="clear_after">Ekranni tozalash, soniya (0 = tozalamaslik)</label>
            <input type="number" id="clear_after" name="clear_after" min="0" max="600" value="{{ old('clear_after', $settings['clear_after'] ?? 15) }}">
        </div>

        <div class="actions">
            <button type="submit" name="action" value="save">Saqlash</button>
            <button type="submit" name="action" value="test" class="secondary">Ulanishni tekshirish</button>
        </div>
    </form>

    <p class="small muted" style="max-width:720px">
        <code>storage/app/frontol-settings.json</code> fayliga saqlanadi va <code>.env</code> dagi <code>FRONTOL_*</code> qiymatlaridan ustun turadi.
        Bu sahifa parolsiz ochiladi, shuning uchun saytni faqat lokal tarmoqda ishlating.
    </p>
</main>
@endsection
