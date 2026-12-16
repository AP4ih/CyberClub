@extends('layouts.app')
@section('title', 'Бронирования — админ-панель')
@section('content')
<section class="page-hero admin-hero admin-bookings-hero">
    <div class="container">
        <div class="section-kicker">CONTROL ROOM / RESERVATIONS</div>
        <h1>УПРАВЛЕНИЕ <span>БРОНИРОВАНИЯМИ</span></h1>
        <p>Поиск, просмотр и изменение статусов бронирований компьютерного клуба.</p>
    </div>
</section>

<section class="section admin-section admin-bookings-page-section">
    <div class="container">
        <div class="admin-quick-nav">
            <a class="admin-quick-link" href="{{ route('admin.dashboard') }}">Обзор</a>
            <a class="admin-quick-link is-active" href="{{ route('admin.bookings') }}">Бронирования</a>
            <a class="admin-quick-link" href="{{ route('admin.dashboard') }}#admin-computers">Компьютеры</a>
            <a class="admin-quick-link" href="{{ route('admin.dashboard') }}#admin-tariffs">Тарифы</a>
            <a class="admin-quick-link" href="{{ route('admin.dashboard') }}#admin-users">Пользователи</a>
        </div>

        @if(session('success'))
            <div class="admin-alert admin-alert-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="admin-alert admin-alert-error">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <div class="admin-booking-summary">
            <article class="stat-card"><span>ВСЕГО БРОНИРОВАНИЙ</span><strong>{{ $summary['total'] }}</strong><small>Все записи в системе</small></article>
            <article class="stat-card"><span>НА СЕГОДНЯ</span><strong>{{ $summary['today'] }}</strong><small>По дате начала</small></article>
            <article class="stat-card"><span>ПОДТВЕРЖДЕНО</span><strong>{{ $summary['confirmed'] }}</strong><small>Ожидают начала или посещения</small></article>
            <article class="stat-card"><span>ОТМЕНЕНО</span><strong>{{ $summary['cancelled'] }}</strong><small>Сохранены в истории</small></article>
        </div>

        <div class="admin-block admin-bookings-block">
            <div class="section-heading">
                <div><div class="section-kicker">01 / BOOKING DATABASE</div><h2>СПИСОК <span>ЗАКАЗОВ</span></h2></div>
                <span class="muted-count">Найдено: {{ $bookings->total() }}</span>
            </div>

            <form method="GET" action="{{ route('admin.bookings') }}" class="admin-filter-form">
                <label>Поиск
                    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Номер заказа, имя, email или ПК">
                </label>
                <label>Статус
                    <select name="status">
                        <option value="">Все статусы</option>
                        <option value="confirmed" @selected(($filters['status'] ?? '') === 'confirmed')>Подтверждено</option>
                        <option value="in_progress" @selected(($filters['status'] ?? '') === 'in_progress')>Идёт сеанс</option>
                        <option value="completed" @selected(($filters['status'] ?? '') === 'completed')>Завершено</option>
                        <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>Отменено</option>
                    </select>
                </label>
                <label>Дата начала
                    <input type="date" name="date" value="{{ $filters['date'] ?? '' }}">
                </label>
                <div class="admin-filter-actions">
                    <button class="btn btn-primary" type="submit">Применить фильтры</button>
                    <a class="admin-reset-link" href="{{ route('admin.bookings') }}">Сбросить</a>
                </div>
            </form>

            @if($bookings->count())
                <div class="table-wrap">
                    <table class="data-table admin-bookings-table">
                        <thead><tr><th>Заказ</th><th>Клиент</th><th>Компьютер</th><th>Время</th><th>Сумма</th><th>Статус / действие</th></tr></thead>
                        <tbody>
                        @foreach($bookings as $booking)
                            @php
                                $statusLabels = ['confirmed' => 'Подтверждено', 'in_progress' => 'Идёт сеанс', 'completed' => 'Завершено', 'cancelled' => 'Отменено'];
                                $duration = (int) ($booking->duration_minutes ?: $booking->duration_hours * 60);
                            @endphp
                            <tr>
                                <td class="table-id">#{{ str_pad($booking->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td><strong>{{ $booking->user->name }}</strong><small>{{ $booking->user->email }}</small></td>
                                <td><strong>{{ $booking->computer->name }}</strong><small>PC-{{ str_pad($booking->computer->number, 2, '0', STR_PAD_LEFT) }} · {{ $booking->tariff->name ?? 'Тариф не указан' }}</small></td>
                                <td><strong>{{ $booking->starts_at->format('d.m.Y H:i') }}</strong><small>До {{ $booking->ends_at->format('H:i') }} · {{ intdiv($duration, 60) }} ч. {{ $duration % 60 ? ($duration % 60).' мин.' : '' }}</small></td>
                                <td class="price-cell">{{ number_format((float) $booking->total_price, 0, ',', ' ') }} ₽</td>
                                <td class="admin-booking-action-cell">
                                    <span class="status-pill status-{{ $booking->status === 'cancelled' ? 'cancelled' : ($booking->status === 'completed' ? 'completed' : 'confirmed') }}">{{ $statusLabels[$booking->status] ?? $booking->status }}</span>
                                    <form method="POST" action="{{ route('admin.bookings.update', $booking) }}" class="admin-status-form">
                                        @csrf @method('PATCH')
                                        <select name="status" aria-label="Статус бронирования">
                                            @foreach($statusLabels as $value => $label)
                                                <option value="{{ $value }}" @selected($booking->status === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button class="mini-btn" type="submit">OK</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="admin-pagination">{{ $bookings->links('pagination.cyberclub') }}</div>
            @else
                <div class="empty-state">По выбранным условиям бронирования не найдены.</div>
            @endif
        </div>
    </div>
</section>
@endsection
