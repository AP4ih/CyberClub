@extends('layouts.app')
@section('title', 'Регистрация')
@section('content')
<section class="auth-section"><div class="container auth-grid"><div class="auth-aside"><div class="section-kicker">JOIN THE SQUAD / 01</div><h1>НАЧНИ СВОЮ<br><span>ИСТОРИЮ.</span></h1><p>Создай аккаунт CyberClub, чтобы бронировать игровые места и следить за своими сессиями.</p><div class="auth-decoration">CC<span>_</span></div></div><div class="form-card"><div class="form-kicker">НОВЫЙ АККАУНТ</div><h2>Регистрация</h2><p class="form-subtitle">Заполни несколько полей — и можно бронировать.</p><form method="POST" action="{{ route('register.store') }}" class="stack-form">@csrf
    <label>Имя<input type="text" name="name" value="{{ old('name') }}" placeholder="Как к тебе обращаться" required maxlength="80" autocomplete="name"></label>
    <label>Электронная почта<input type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" required autocomplete="email"></label>
    <label>Пароль<input type="password" name="password" placeholder="Не менее 8 символов" required autocomplete="new-password"></label>
    <label>Повтори пароль<input type="password" name="password_confirmation" placeholder="Повтори пароль" required autocomplete="new-password"></label>
    <button class="btn btn-primary btn-full" type="submit">Создать аккаунт <span>↗</span></button>
</form><p class="form-bottom">Уже есть аккаунт? <a href="{{ route('login') }}">Войти</a></p></div></div></section>
@endsection
