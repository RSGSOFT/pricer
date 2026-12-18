@extends('layouts.app')

@section('title', 'Bazaga ulanish xatosi')

@section('content')
<main>
    <div class="panel error">
        <h1>Frontol bazasini o'qib bo'lmadi</h1>
        <p><code>{{ $message }}</code></p>
        <p class="muted">Baza yo'li, foydalanuvchi va parolni
            <a href="{{ route('settings.edit') }}">Sozlamalar</a> sahifasida kiriting va “Ulanishni tekshirish” tugmasini bosing.
            Firebird xizmati ishlab turishi va <code>pdo_firebird</code> PHP kengaytmasi yoqilgan bo'lishi kerak.</p>
        <p><a href="{{ route('settings.edit') }}"><button type="button">Sozlamalarni ochish</button></a></p>
    </div>
</main>
@endsection
