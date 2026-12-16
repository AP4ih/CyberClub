@extends('layouts.app')
@section('title', 'Вход')
@section('content')
<section class="auth-section"><div class="container auth-grid"><div class="auth-aside"><div class="section-kicker">WELCOME BACK / 02</div><h1>ВОЗВРАЩАЙСЯ<br><span>В ИГРУ.</span></h1><p>Войди в аккаунт, чтобы выбрать компьютер и продолжить свою игровую историю.</p><div class="auth-decoration">CC<span>_</span></div></div><div class="form-card"><div class="form-kicker">ЛИЧНЫЙ ДОСТУП</div><h2>Вход в систему</h2><p class="form-subtitle">Укажи данные своего аккаунта.</p><form method="POST" action="{{ route('login.store') }}" class="stack-form">@csrf
    <label>Электронная почта<input type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" required autocomplete="email" autofocus></label>
    <label>Пароль<input type="password" name="password" placeholder="Твой пароль" required autocomplete="current-password"></label>
    <label class="check-line"><input type="checkbox" name="remember" value="1"> Запомнить меня</label>
    <button class="btn btn-primary btn-full" type="submit">Войти <span>↗</span></button>
</form><p class="form-bottom">Ещё нет аккаунта? <a href="{{ route('register') }}">Зарегистрироваться</a></p></div></div></section>
@endsection
