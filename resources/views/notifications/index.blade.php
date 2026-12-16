@extends('layouts.app')
@section('title', 'Центр уведомлений')

@section('content')
<section class="page-hero">
    <div class="container">
        <div class="section-kicker">CYBERCLUB / NOTIFICATIONS</div>
        <h1>ЦЕНТР <span>УВЕДОМЛЕНИЙ</span></h1>
        <p>События, связанные с бронированиями и работой компьютерного клуба.</p>
    </div>
</section>

<section class="section notification-page">
    <div class="container">
        <div class="notification-toolbar">
            <div class="notification-filters" aria-label="Фильтр уведомлений">
                <a class="{{ ($filters['filter'] ?? 'all') !== 'unread' ? 'is-active' : '' }}" href="{{ route('notifications.index', ['filter' => 'all']) }}">Все</a>
                <a class="{{ ($filters['filter'] ?? '') === 'unread' ? 'is-active' : '' }}" href="{{ route('notifications.index', ['filter' => 'unread']) }}">Непрочитанные ({{ $unreadCount }})</a>
            </div>
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf @method('PATCH')
                    <button class="notification-read-all" type="submit">Отметить все прочитанными</button>
                </form>
            @endif
        </div>

        @if($notifications->count())
            <div class="notification-list">
                @foreach($notifications as $notification)
                    @php
                        $payload = $notification->data ?? [];
                    @endphp
                    <article class="notification-card {{ $notification->read_at ? '' : 'is-unread' }} {{ $focusId === $notification->id ? 'is-focused' : '' }}">
                        <div class="notification-card-main">
                            <h3>{{ data_get($payload, 'title', 'Уведомление CyberClub') }}</h3>
                            <p>{{ data_get($payload, 'message', '') }}</p>
                            <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('d.m.Y H:i') }}</time>
                        </div>
                        <div class="notification-card-actions">
                            <a href="{{ route('notifications.open', $notification->id) }}">Открыть раздел ↗</a>
                            @if(!$notification->read_at)
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit">Прочитано</button>
                                </form>
                            @else
                                <span class="notification-read-label">Прочитано</span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $notifications->links('pagination.cyberclub') }}</div>
        @else
            <div class="admin-empty-state">{{ ($filters['filter'] ?? '') === 'unread' ? 'Непрочитанных уведомлений нет.' : 'Уведомлений пока нет. Здесь будут отображаться изменения ваших бронирований.' }}</div>
        @endif
    </div>
</section>
@endsection
