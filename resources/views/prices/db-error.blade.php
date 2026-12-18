@extends('layouts.app')

@section('title', __('ui.db_error_page_title'))

@section('content')
<main>
    <div class="panel error">
        <h1>{{ __('ui.db_error_title') }}</h1>
        <p><code>{{ $message }}</code></p>
        <p class="muted">{{ __('ui.db_error_long') }}</p>

        <p><a href="{{ route('settings.edit') }}"><button type="button">{{ __('ui.open_settings') }}</button></a></p>
    </div>
</main>
@endsection
