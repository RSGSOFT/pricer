@extends('layouts.app')

@section('title', __('ui.nav_settings') . ' — ' . __('ui.app_name'))

@push('head')
<style>
    .form { max-width: 720px; }
    .form h2 { border-bottom: 1px solid var(--line); }
    .fields { padding: 14px; display: grid; grid-template-columns: 200px 1fr; gap: 12px 16px; align-items: center; }
    .fields label { color: var(--muted); }
    .fields input, .fields select { width: 100%; }
    .fields .hint { grid-column: 2; margin-top: -8px; font-size: 12px; color: var(--muted); }
    .actions { padding: 14px; border-top: 1px solid var(--line); display: flex; gap: 10px; }
    button.secondary { background: transparent; color: var(--accent); border: 1px solid var(--accent); }
    .notice { padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; max-width: 720px; }
    .notice.ok { background: var(--ok-bg); color: var(--ok); }
    .notice.bad { background: var(--bad-bg); color: var(--danger); word-break: break-word; }
    .prefix-row { display: flex; gap: 8px; margin-bottom: 8px; }
    .prefix-row input.p { width: 70px; min-width: 0; flex: none; text-align: center; }
    .prefix-row input.n { flex: 1; min-width: 0; }
    .prefix-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .fields .notice { margin: 10px 0 0; }
    .fields input[type=checkbox] { width: 22px; height: 22px; margin: 0; accent-color: var(--accent); }
    .themes { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px; }
    .fields .theme { display: flex; align-items: center; gap: 5px; padding: 8px 10px; border: 2px solid; border-radius: 10px; cursor: pointer; position: relative; }
    .fields .theme input { position: absolute; width: 1px; opacity: 0; pointer-events: none; }
    .theme .sw { width: 18px; height: 18px; border-radius: 50%; flex: none; box-shadow: inset 0 0 0 1px rgba(0,0,0,.12); }
    .theme .tn { font-size: 13px; font-weight: 600; margin-left: 4px; line-height: 1.2; }
    .theme.on { outline: 3px solid var(--accent); outline-offset: 1px; }
    input[type=password], input[type=number] { padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px; font: inherit; background: var(--input); color: var(--text); }
</style>
@endpush

@section('content')
<main>
    <h1 style="margin-bottom:16px">{{ __('ui.nav_settings') }}</h1>

    @if(!$ready)
        <div class="notice bad">{{ __('ui.migrate_needed') }}</div>
    @endif
    @if(session('saved'))
        <div class="notice ok">{{ __('ui.settings_saved') }}</div>
    @endif
    @if(session('test'))
        <div class="notice {{ session('test')['ok'] ? 'ok' : 'bad' }}">{{ session('test')['message'] }}</div>
    @endif
    @if($errors->any())
        <div class="notice bad">{{ implode(' ', $errors->all()) }}</div>
    @endif

    <form method="post" action="{{ route('settings.update') }}" class="panel form">
        @csrf
        <h2>{{ __('ui.db_section') }}</h2>
        <div class="fields">
            <label for="host">{{ __('ui.host') }}</label>
            <input type="text" id="host" name="host" value="{{ old('host', $settings['host']) }}" required>

            <label for="port">{{ __('ui.port') }}</label>
            <input type="number" id="port" name="port" value="{{ old('port', $settings['port']) }}" required>

            <label for="database">{{ __('ui.db_path') }}</label>
            <input type="text" id="database" name="database" value="{{ old('database', $settings['database']) }}" placeholder="D:\bases\frontol\MAIN.GDB" required>
            <div class="hint">{{ __('ui.db_path_hint') }}</div>

            <label for="username">{{ __('ui.username') }}</label>
            <input type="text" id="username" name="username" value="{{ old('username', $settings['username']) }}" required>

            <label for="password">{{ __('ui.password') }}</label>
            <input type="password" id="password" name="password" value="" autocomplete="new-password"
                   placeholder="{{ $settings['password'] !== '' ? __('ui.password_saved') : __('ui.password_unset') }}">

            <label for="charset">{{ __('ui.charset') }}</label>
            <select id="charset" name="charset">
                @foreach(['UTF8', 'WIN1251'] as $cs)
                    <option value="{{ $cs }}" @if(old('charset', strtoupper($settings['charset'])) === $cs) selected @endif>{{ $cs }}</option>
                @endforeach
            </select>
        </div>

        <h2>{{ __('ui.scale_section') }}</h2>
        <div class="fields">
            <label>{{ __('ui.scale_prefixes') }}</label>
            <div>
                <div id="prefixes">
                    @foreach(array_values(old('scale_prefixes', $settings['scale_prefixes'])) as $i => $row)
                        @include('settings-prefix', ['i' => $i, 'row' => $row])
                    @endforeach
                </div>
                <template id="prefix-row">@include('settings-prefix', ['i' => '__i__', 'row' => []])</template>
                <div class="prefix-actions">
                    <button type="button" class="secondary" id="add-prefix">+ {{ __('ui.scale_prefix') }}</button>
                    <button type="submit" name="action" value="prefixes" class="secondary" data-ajax>{{ __('ui.prefixes_get') }}</button>
                </div>
                <div class="notice" data-result="prefixes" role="status" hidden></div>
            </div>
            <div class="hint" style="margin-top:0">{{ __('ui.scale_hint') }}</div>
        </div>

        <h2>{{ __('ui.display_section') }}</h2>
        <div class="fields">
            <label for="locale">{{ __('ui.language') }}</label>
            <select id="locale" name="locale">
                @foreach(\App\Support\Appearance::LOCALES as $code => $langName)
                    <option value="{{ $code }}" @if(old('locale', \App\Support\Appearance::locale()) === $code) selected @endif>{{ $langName }}</option>
                @endforeach
            </select>

            <label>{{ __('ui.theme') }}</label>
            <div class="themes">
                @php $currentTheme = old('theme', \App\Support\Appearance::themeKey()); @endphp
                @foreach(\App\Support\Appearance::THEMES as $key => $th)
                    <label class="theme {{ $currentTheme === $key ? 'on' : '' }}" style="background:{{ $th['panel'] }};color:{{ $th['text'] }};border-color:{{ $th['line'] }}">
                        <input type="radio" name="theme" value="{{ $key }}" @if($currentTheme === $key) checked @endif>
                        <span class="sw" style="background:linear-gradient(135deg,{{ $th['hero1'] }},{{ $th['hero2'] }})"></span>
                        <span class="sw" style="background:linear-gradient(135deg,{{ $th['price1'] }},{{ $th['price2'] }})"></span>
                        <span class="sw" style="background:{{ $th['bg'] }}"></span>
                        <span class="tn">{{ $th['name'] }}</span>
                    </label>
                @endforeach
            </div>

            <label for="currency">{{ __('ui.currency') }}</label>
            <input type="text" id="currency" name="currency" value="{{ old('currency', $settings['currency']) }}">

            <label for="price_decimals">{{ __('ui.price_decimals') }}</label>
            <input type="number" id="price_decimals" name="price_decimals" min="0" max="4" value="{{ old('price_decimals', $settings['price_decimals']) }}">

            <label for="per_page">{{ __('ui.per_page') }}</label>
            <input type="number" id="per_page" name="per_page" min="10" max="500" value="{{ old('per_page', $settings['per_page']) }}">

            <label for="clear_after">{{ __('ui.clear_after') }}</label>
            <input type="number" id="clear_after" name="clear_after" min="0" max="600" value="{{ old('clear_after', $settings['clear_after'] ?? 15) }}">

            @foreach(['show_qty', 'show_min_price'] as $field)
                <label for="{{ $field }}">{{ __('ui.' . $field) }}</label>
                <div>
                    <input type="hidden" name="{{ $field }}" value="0">
                    <input type="checkbox" id="{{ $field }}" name="{{ $field }}" value="1" @if(old($field, $settings[$field])) checked @endif>
                </div>
            @endforeach
        </div>

        <div class="actions">
            <button type="submit" name="action" value="save">{{ __('ui.save') }}</button>
            <button type="submit" name="action" value="test" class="secondary" data-ajax>{{ __('ui.test_connection') }}</button>
        </div>
        <div class="notice" data-result="test" role="status" style="margin:0 14px 14px" hidden></div>
    </form>

    <p class="small muted" style="max-width:720px">{{ __('ui.settings_note') }}</p>
</main>
<script>
    (function () {
        var form = document.querySelector('form.form');
        var list = document.getElementById('prefixes');
        var next = list.children.length;

        function addRow(prefix, name) {
            var box = document.createElement('div');
            box.innerHTML = document.getElementById('prefix-row').innerHTML.replace(/__i__/g, next++);
            var row = box.firstElementChild;
            row.querySelector('.p').value = prefix;
            row.querySelector('.n').value = name;
            list.appendChild(row);
            return row;
        }

        document.getElementById('add-prefix').addEventListener('click', function () {
            addRow('', '').querySelector('.p').focus();
        });
        list.addEventListener('click', function (e) {
            var button = e.target.closest('.remove');
            if (button) { button.parentNode.remove(); }
        });

        // These buttons only ask the server; the form, with a typed password, stays as it is.
        form.querySelectorAll('[data-ajax]').forEach(function (button) {
            button.addEventListener('click', function (e) {
                e.preventDefault();
                if (!form.reportValidity()) { return; }
                var data = new FormData(form);
                data.set('action', button.value);
                var result = form.querySelector('[data-result="' + button.value + '"]');
                button.disabled = true;
                fetch(form.getAttribute('action'), { method: 'POST', body: data, headers: { Accept: 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (r) {
                        if (r.ok && r.prefixes) {
                            list.innerHTML = '';
                            r.prefixes.forEach(function (p) { addRow(p.prefix, p.name); });
                        }
                        var errors = Object.keys(r.errors || {}).map(function (k) { return r.errors[k][0]; });
                        return { ok: r.ok, message: errors.join(' ') || r.message };
                    })
                    .catch(function (e) { return { ok: false, message: String(e) }; })
                    .then(function (r) {
                        result.className = 'notice ' + (r.ok ? 'ok' : 'bad');
                        result.textContent = r.message;
                        result.hidden = false;
                        button.disabled = false;
                    });
            });
        });
    })();
    document.querySelectorAll('.theme input').forEach(function (r) {
        r.addEventListener('change', function () {
            document.querySelectorAll('.theme').forEach(function (l) { l.classList.toggle('on', l.contains(r)); });
        });
    });
</script>
@endsection
