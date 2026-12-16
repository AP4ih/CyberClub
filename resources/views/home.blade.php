@extends('layouts.app')
@section('title', 'Главная')
@section('content')
<section class="hero-section">
    <div class="container hero-grid">
        <div class="hero-copy">
            <div class="eyebrow"><span class="eyebrow-dot"></span> КОМПЬЮТЕРНЫЙ КЛУБ НОВОГО ПОКОЛЕНИЯ</div>
            <h1>ТВОЯ ИГРА.<br><span>ТВОИ ПРАВИЛА.</span></h1>
            <p class="hero-text">Мощные игровые компьютеры, комфортная атмосфера и бронирование места за пару минут. Выбирай станцию и выходи на новый уровень.</p>
            <div class="hero-actions"><a class="btn btn-primary" href="{{ route('booking.create') }}">Забронировать место <span>↗</span></a><a class="btn btn-ghost" href="#about">Узнать о клубе <span>↓</span></a></div>
            <div class="hero-metrics"><div><strong>{{ $computersCount }}</strong><span>игровых мест</span></div><div><strong>24/7</strong><span>работаем круглосуточно</span></div><div><strong>{{ $tariffs->count() }}</strong><span>класса оборудования</span></div></div>
        </div>
        <div class="hero-art">
            <div class="hero-orbit orbit-a"></div><div class="hero-orbit orbit-b"></div>
            <div class="hero-screen"><div class="screen-top"><span></span><span></span><span></span><b>CYBER / STATION 01</b></div><div class="screen-content"><div class="screen-tag">NEXT LEVEL EXPERIENCE</div><div class="screen-title">PLAY<br>WITHOUT<br><em>LIMITS</em></div><div class="screen-bottom"><span>RTX GRAPHICS</span><span>01 — 12</span></div></div></div>
            <div class="floating-chip chip-top"><span class="chip-icon">✦</span><span><b>HIGH FPS</b><small>Плавная игра</small></span></div>
            <div class="floating-chip chip-bottom"><span class="live-dot"></span><span><b>{{ max(0, $computersCount - $occupiedNow) }} МЕСТ ДОСТУПНО</b><small>По данным клуба сейчас</small></span></div>
            <div class="hero-cross cross-one">＋</div><div class="hero-cross cross-two">＋</div>
        </div>
    </div>
    <div class="hero-line"></div>
</section>
<section class="section section-intro" id="about">
    <div class="container intro-grid"><div><div class="section-kicker">01 / О КЛУБЕ</div><h2>МЕСТО, ГДЕ<br>НАЧИНАЕТСЯ <span>ПОБЕДА</span></h2></div><div class="intro-text"><p>CyberClub — пространство для тех, кто ценит производительность, удобство и хорошую игровую атмосферу. Выбирай подходящий компьютер, бронируй время онлайн и приходи играть.</p><div class="intro-note"><span>✳</span> Никаких звонков и ожидания — всё бронирование в одном месте.</div></div></div>
</section>
<section class="section section-dark" id="computers">
    <div class="container"><div class="section-heading"><div><div class="section-kicker">02 / ИГРОВЫЕ МЕСТА</div><h2>ВЫБИРАЙ СВОЮ <span>СТАНЦИЮ</span></h2></div><a class="text-link" href="{{ route('booking.create') }}">Все места <span>↗</span></a></div>
        <div class="feature-grid"><article class="feature-card feature-card-main"><div class="feature-index">STATION / 01</div><div class="feature-glow"></div><div class="feature-icon">⌘</div><h3>POWER<br>SETUP</h3><p>Мощные игровые конфигурации для требовательных проектов и высоких настроек графики.</p><a href="{{ route('booking.create') }}" class="feature-arrow">Выбрать место <span>↗</span></a></article><article class="feature-card"><div class="feature-index">STATION / 02</div><div class="feature-icon">◈</div><h3>COMFORT<br>ZONE</h3><p>Продуманные игровые места, удобные кресла и всё необходимое для долгих игровых сессий.</p><a href="{{ route('booking.create') }}" class="feature-arrow">Выбрать место <span>↗</span></a></article><article class="feature-card"><div class="feature-index">STATION / 03</div><div class="feature-icon">⌁</div><h3>YOUR<br>SESSION</h3><p>Выбирай удобное время и длительность посещения. Система заранее рассчитает стоимость.</p><a href="{{ route('booking.create') }}" class="feature-arrow">Забронировать <span>↗</span></a></article></div>
    </div>
</section>
<section class="section tariffs-section" id="tariffs"><div class="container"><div class="section-heading"><div><div class="section-kicker">03 / КЛАССЫ ОБОРУДОВАНИЯ</div><h2>ВЫБИРАЙ СВОЙ <span>УРОВЕНЬ</span></h2></div><p class="heading-note">Цена зависит от реального<br>оборудования выбранного ПК.</p></div>
    @if($tariffs->count())<div class="tariff-grid">@foreach($tariffs as $tariff)<article class="tariff-card"><div class="tariff-top"><span class="tariff-bullet"></span><span>HARDWARE CLASS</span></div><h3>{{ $tariff->name }}</h3><p>{{ $tariff->description ?: 'Игровое время на выбранной станции.' }}</p><div class="tariff-price"><strong>{{ number_format((float)$tariff->price_per_hour, 0, ',', ' ') }} ₽</strong><span>/ час</span><p class="daytime-discount-note">−20% на брони днём · 06:00–19:00</p></div><a class="btn btn-outline" href="{{ route('booking.create') }}">Выбрать компьютер <span>↗</span></a></article>@endforeach</div>@else<div class="empty-state">Тарифы появятся здесь после настройки базы данных.</div>@endif
</div></section>
<section class="cta-section"><div class="container cta-inner"><div><div class="section-kicker">READY PLAYER ONE?</div><h2>ТВОЁ МЕСТО<br><span>УЖЕ ЖДЁТ.</span></h2></div><a class="btn btn-primary btn-large" href="{{ route('booking.create') }}">Начать игру <span>↗</span></a><div class="cta-rings"></div></div></section>
@endsection
