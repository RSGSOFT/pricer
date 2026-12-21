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
            @foreach(['scale_weight_prefix', 'scale_count_prefix'] as $field)
                <label for="{{ $field }}">{{ __('ui.' . $field) }}</label>
                <input type="text" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $settings[$field]) }}"
                       inputmode="numeric" pattern="[0-9]{2}" maxlength="2" autocomplete="off">
            @endforeach
            <div class="hint">{{ __('ui.scale_hint') }}</div>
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
        </div>

        <div class="actions">
            <button type="submit" name="action" value="save">{{ __('ui.save') }}</button>
            <button type="submit" name="action" value="test" class="secondary">{{ __('ui.test_connection') }}</button>
        </div>
    </form>

    <p class="small muted" style="max-width:720px">{{ __('ui.settings_note') }}</p>
</main>
<script>
    document.querySelectorAll('.theme input').forEach(function (r) {
        r.addEventListener('change', function () {
            document.querySelectorAll('.theme').forEach(function (l) { l.classList.toggle('on', l.contains(r)); });
        });
    });
</script>
@endsection
