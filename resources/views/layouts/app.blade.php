<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CyberClub') — компьютерный клуб</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Orbitron:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/cyberclub.css') }}">
    @stack('styles')
</head>
<body class="{{ request()->routeIs('booking.create') ? 'booking-screen' : '' }}">
<div class="ambient ambient-one"></div><div class="ambient ambient-two"></div>
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="{{ route('home') }}"><span class="brand-mark">C</span><span>CYBER<span class="brand-accent">CLUB</span><small>PLAY BEYOND</small></span></a>
        <button class="menu-toggle" aria-label="Открыть меню" data-menu-toggle>☰</button>
        <nav class="main-nav" data-main-nav>
            <a href="{{ route('home') }}#about">О клубе</a>
            <a href="{{ route('home') }}#tariffs">Тарифы</a>
            <a href="{{ route('booking.create') }}">Игровые места</a>
            @auth
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}">Панель</a>
                    <a href="{{ route('admin.bookings') }}">Брони</a>
                    <a href="{{ route('admin.statistics') }}">Статистика</a>
                @else
                    <a href="{{ route('account') }}">Мой кабинет</a>
                @endif
                @php($headerUnreadCount = auth()->user()->unreadNotifications()->count())
                <a class="nav-notifications" href="{{ route('notifications.index') }}">
                    Сообщения
                    <b class="notification-badge" data-notification-count @if($headerUnreadCount < 1) hidden @endif>{{ $headerUnreadCount > 99 ? '99+' : $headerUnreadCount }}</b>
                </a>
                <form action="{{ route('logout') }}" method="POST" class="nav-form">@csrf<button class="nav-login" type="submit">Выйти</button></form>
            @else
                <a href="{{ route('login') }}">Войти</a>
                <a class="nav-cta" href="{{ route('register') }}">Регистрация <span>↗</span></a>
            @endauth
        </nav>
    </div>
</header>
<main>
    @if(session('success'))<div class="container flash flash-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="container flash flash-error"><strong>Проверьте данные:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
<footer class="site-footer">
    <div class="container footer-inner"><a class="brand brand-small" href="{{ route('home') }}"><span class="brand-mark">C</span><span>CYBER<span class="brand-accent">CLUB</span><small>PLAY BEYOND</small></span></a><p>Играй на своём уровне. © {{ date('Y') }} CyberClub</p><span class="footer-status"><i></i> Локальная демо-система</span></div>
</footer>
<script src="{{ asset('js/cyberclub.js') }}"></script>
@auth
<script>
(function () {
    const badge = document.querySelector('[data-notification-count]');
    const unreadLabel = document.querySelector('[data-notification-unread-label]');
    const endpoint = @json(route('notifications.unread-count'));
    if (!badge || !endpoint) return;

    async function refreshUnreadCount() {
        if (document.visibilityState !== 'visible') return;
        try {
            const response = await fetch(endpoint, {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store',
                credentials: 'same-origin'
            });
            if (!response.ok) return;
            const payload = await response.json();
            const count = Math.max(0, Number(payload.count) || 0);
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.hidden = count === 0;
            if (unreadLabel) unreadLabel.textContent = String(count);
        } catch (error) {
            // Notification polling is optional; the page remains usable offline.
        }
    }

    refreshUnreadCount();
    window.setInterval(refreshUnreadCount, 45000);
    document.addEventListener('visibilitychange', refreshUnreadCount);
})();
</script>
@endauth
@stack('scripts')
</body>
</html>
