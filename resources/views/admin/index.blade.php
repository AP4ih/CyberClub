@extends('layouts.app')
@section('title', 'Панель администратора')
@section('content')
<section class="page-hero admin-hero admin-page-hero">
    <div class="container">
        <div class="section-kicker">CONTROL ROOM / ADMIN</div>
        <h1>ПАНЕЛЬ <span>УПРАВЛЕНИЯ</span></h1>
        <p>Основные инструменты управления компьютерным клубом CyberClub.</p>
    </div>
</section>

<section class="section admin-section admin-page">
    <div class="container">
        @if(session('success'))
            <div class="admin-alert admin-alert-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="admin-alert admin-alert-error">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <nav class="admin-quick-nav" aria-label="Разделы панели администратора">
            <a class="admin-quick-link is-active" href="{{ route('admin.dashboard') }}">Обзор</a>
            <a class="admin-quick-link" href="{{ route('admin.bookings') }}">Бронирования <span>{{ $stats['bookings'] }}</span></a>
            <a class="admin-quick-link" href="{{ route('admin.statistics') }}">Статистика ↗</a>
            <a class="admin-quick-link" href="{{ route('notifications.index') }}">Уведомления ↗</a>
            <a class="admin-quick-link" href="#admin-computers">Компьютеры <span>{{ $computers->count() }}</span></a>
            <a class="admin-quick-link" href="#admin-tariffs">Тарифы <span>{{ $tariffs->count() }}</span></a>
            <a class="admin-quick-link" href="#admin-users">Пользователи <span>{{ $stats['users'] }}</span></a>
        </nav>

        <section class="admin-overview">
            <div class="admin-section-heading">
                <div>
                    <div class="section-kicker">OVERVIEW / CLUB STATUS</div>
                    <h2>СВОДКА <span>КЛУБА</span></h2>
                </div>
                <span class="admin-updated-label">Текущие данные</span>
            </div>
            <div class="admin-stats-grid">
                <article class="admin-stat-card">
                    <span class="admin-stat-icon">PC</span>
                    <div class="admin-stat-label">АКТИВНЫЕ ПК</div>
                    <strong>{{ $stats['computers'] }}</strong>
                    <small>Игровые места в работе</small>
                </article>
                <article class="admin-stat-card">
                    <span class="admin-stat-icon">US</span>
                    <div class="admin-stat-label">ПОЛЬЗОВАТЕЛИ</div>
                    <strong>{{ $stats['users'] }}</strong>
                    <small>Клиентские аккаунты</small>
                </article>
                <article class="admin-stat-card">
                    <span class="admin-stat-icon">BK</span>
                    <div class="admin-stat-label">БРОНИРОВАНИЯ</div>
                    <strong>{{ $stats['bookings'] }}</strong>
                    <small>Всего записей в системе</small>
                </article>
                <article class="admin-stat-card admin-stat-card-accent">
                    <span class="admin-stat-icon">₽</span>
                    <div class="admin-stat-label">РАСЧЁТНАЯ ВЫРУЧКА</div>
                    <strong>{{ number_format((float) $stats['revenue'], 0, ',', ' ') }} ₽</strong>
                    <small>Подтверждённые, выполняемые и завершённые брони</small>
                </article>
            </div>
        </section>

        <section class="admin-panel-section" id="admin-bookings">
            <div class="admin-section-heading">
                <div>
                    <div class="section-kicker">01 / RESERVATIONS</div>
                    <h2>ПОСЛЕДНИЕ <span>БРОНИРОВАНИЯ</span></h2>
                </div>
                <a class="admin-section-action" href="{{ route('admin.bookings') }}">Все бронирования <span>↗</span></a>
            </div>
            @if($bookings->count())
                <div class="admin-table-shell">
                    <div class="table-wrap">
                        <table class="data-table admin-dashboard-table">
                            <thead>
                                <tr><th>ЗАКАЗ</th><th>КЛИЕНТ</th><th>КОМПЬЮТЕР</th><th>ДАТА И ВРЕМЯ</th><th>СУММА</th><th>СТАТУС / ДЕЙСТВИЕ</th></tr>
                            </thead>
                            <tbody>
                            @foreach($bookings as $booking)
                                @php
                                    $statusLabels = ['confirmed' => 'Подтверждено', 'in_progress' => 'Идёт сеанс', 'cancelled' => 'Отменено', 'completed' => 'Завершено'];
                                    $duration = (int) ($booking->duration_minutes ?: $booking->duration_hours * 60);
                                @endphp
                                <tr>
                                    <td><span class="admin-order-id">#{{ str_pad($booking->id, 4, '0', STR_PAD_LEFT) }}</span></td>
                                    <td><strong>{{ $booking->user->name }}</strong><small>{{ $booking->user->email }}</small></td>
                                    <td><strong>PC-{{ str_pad($booking->computer->number, 2, '0', STR_PAD_LEFT) }}</strong><small>{{ $booking->computer->name }}</small></td>
                                    <td><strong>{{ $booking->starts_at->format('d.m.Y') }}</strong><small>{{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }} · {{ intdiv($duration, 60) }} ч. {{ $duration % 60 ? ($duration % 60).' мин.' : '' }}</small></td>
                                    <td><span class="admin-price">{{ number_format((float) $booking->total_price, 0, ',', ' ') }} ₽</span></td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.bookings.update', $booking) }}" class="admin-row-status-form">
                                            @csrf @method('PATCH')
                                            <select name="status" aria-label="Статус бронирования">
                                                @foreach($statusLabels as $value => $label)
                                                    <option value="{{ $value }}" @selected($booking->status === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="admin-save-button">OK</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="admin-empty-state">Бронирований пока нет.</div>
            @endif
        </section>

        <section class="admin-panel-section" id="admin-computers">
            <div class="admin-section-heading">
                <div>
                    <div class="section-kicker">02 / HARDWARE</div>
                    <h2>ИГРОВЫЕ <span>КОМПЬЮТЕРЫ</span></h2>
                    <p class="admin-section-description">Добавление, редактирование характеристик и контроль технического состояния.</p>
                </div>
                <span class="admin-section-count">{{ $computers->count() }} мест</span>
            </div>

            <details class="admin-create-card">
                <summary><span class="admin-create-plus">＋</span><span><strong>Добавить компьютер</strong><small>Создать новое игровое место</small></span></summary>
                <form method="POST" action="{{ route('admin.computers.store') }}" class="admin-form-grid">
                    @csrf
                    <label>Номер ПК<input type="number" name="number" min="1" max="999" required></label>
                    <label>Название<input name="name" placeholder="CORE Station" required></label>
                    <label>Зона<input name="zone" value="Основной зал" required></label>
                    <label>Класс оборудования
                        <select name="tariff_id" required>
                            @foreach($tariffs->where('is_active', true) as $class)
                                <option value="{{ $class->id }}">{{ $class->name }} — {{ number_format((float) $class->price_per_hour, 0, ',', ' ') }} ₽/ч</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Процессор<input name="cpu" placeholder="Intel Core i5"></label>
                    <label>Видеокарта<input name="gpu" placeholder="GeForce RTX"></label>
                    <label>Оперативная память<input name="ram" placeholder="32 GB"></label>
                    <label>Монитор<input name="monitor" placeholder="24″ Full HD / 165 Hz"></label>
                    <label>Статус<select name="status"><option value="active">Активен</option><option value="maintenance">Обслуживание</option></select></label>
                    <label class="admin-form-wide">Описание<input name="description" placeholder="Дополнительная информация"></label>
                    <div class="admin-form-wide"><button class="btn btn-primary" type="submit">Добавить компьютер</button></div>
                </form>
            </details>

            <div class="admin-computer-grid">
                @foreach($computers as $computer)
                    <article class="admin-computer-card">
                        <div class="admin-computer-card-top">
                            <span class="admin-computer-id">PC-{{ str_pad($computer->number, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="admin-state {{ $computer->status === 'active' ? 'is-active' : 'is-service' }}">
                                <i></i>{{ $computer->status === 'active' ? 'Активен' : 'Обслуживание' }}
                            </span>
                        </div>
                        <div class="admin-computer-main">
                            <strong>{{ $computer->name }}</strong>
                            <span>{{ $computer->zone }}</span>
                        </div>
                        <div class="admin-computer-specs">
                            <span>{{ $computer->tariff->name ?? 'Без класса' }}</span>
                            <span>{{ $computer->cpu ?: 'Процессор не указан' }}</span>
                            <span>{{ $computer->gpu ?: 'Видеокарта не указана' }}</span>
                        </div>
                        <div class="admin-computer-card-footer">
                            <small>{{ $computer->bookings_count }} бронир.</small>
                            <details class="admin-inline-edit">
                                <summary>Изменить <span>⌄</span></summary>
                                <div class="admin-edit-popover">
                                    <form method="POST" action="{{ route('admin.computers.update', $computer) }}" class="admin-form-grid">
                                        @csrf @method('PATCH')
                                        <label>Номер<input type="number" name="number" value="{{ $computer->number }}" required></label>
                                        <label>Название<input name="name" value="{{ $computer->name }}" required></label>
                                        <label>Зона<input name="zone" value="{{ $computer->zone }}" required></label>
                                        <label>Класс оборудования
                                            <select name="tariff_id" required>
                                                @foreach($tariffs as $class)
                                                    <option value="{{ $class->id }}" @selected($computer->tariff_id == $class->id)>{{ $class->name }} — {{ number_format((float) $class->price_per_hour, 0, ',', ' ') }} ₽/ч</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        <label>Процессор<input name="cpu" value="{{ $computer->cpu }}"></label>
                                        <label>Видеокарта<input name="gpu" value="{{ $computer->gpu }}"></label>
                                        <label>ОЗУ<input name="ram" value="{{ $computer->ram }}"></label>
                                        <label>Монитор<input name="monitor" value="{{ $computer->monitor }}"></label>
                                        <label>Статус<select name="status"><option value="active" @selected($computer->status === 'active')>Активен</option><option value="maintenance" @selected($computer->status === 'maintenance')>Обслуживание</option></select></label>
                                        <label class="admin-form-wide">Описание<input name="description" value="{{ $computer->description }}"></label>
                                        <div class="admin-form-wide admin-edit-actions">
                                            <button type="submit" class="admin-save-button">Сохранить изменения</button>
                                        </div>
                                    </form>
                                    <form method="POST" action="{{ route('admin.computers.destroy', $computer) }}" onsubmit="return confirm('Удалить компьютер?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="admin-danger-button">Удалить компьютер</button>
                                    </form>
                                </div>
                            </details>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="admin-panel-section" id="admin-tariffs">
            <div class="admin-section-heading">
                <div>
                    <div class="section-kicker">03 / TARIFFS</div>
                    <h2>КЛАССЫ <span>ОБОРУДОВАНИЯ</span></h2>
                    <p class="admin-section-description">Стоимость часа и назначение классов игровым компьютерам.</p>
                </div>
                <span class="admin-section-count">{{ $tariffs->count() }} класса</span>
            </div>

            <details class="admin-create-card">
                <summary><span class="admin-create-plus">＋</span><span><strong>Добавить класс оборудования</strong><small>Создать новый класс и установить стоимость</small></span></summary>
                <form method="POST" action="{{ route('admin.tariffs.store') }}" class="admin-form-grid">
                    @csrf
                    <label>Название<input name="name" placeholder="Например, PRO" required></label>
                    <label>Цена за час, ₽<input type="number" name="price_per_hour" min="1" step="0.01" required></label>
                    <label>Описание<input name="description" placeholder="Описание класса"></label>
                    <label class="admin-checkbox-label"><input type="checkbox" name="is_active" value="1" checked> Активен</label>
                    <div><button class="btn btn-primary" type="submit">Добавить класс</button></div>
                </form>
            </details>

            <div class="admin-tariff-grid">
                @foreach($tariffs as $tariff)
                    <article class="admin-tariff-card">
                        <div class="admin-tariff-card-head">
                            <span class="admin-tariff-name">{{ $tariff->name }}</span>
                            <span class="admin-state {{ $tariff->is_active ? 'is-active' : 'is-service' }}"><i></i>{{ $tariff->is_active ? 'Активен' : 'Отключён' }}</span>
                        </div>
                        <div class="admin-tariff-price">{{ number_format((float) $tariff->price_per_hour, 0, ',', ' ') }} <small>₽ / час</small></div>
                        <p>{{ $tariff->description ?: 'Описание не добавлено.' }}</p>
                        <div class="admin-tariff-meta">{{ $tariff->computers_count }} компьютеров используют этот класс</div>
                        <details class="admin-inline-edit admin-tariff-edit">
                            <summary>Редактировать класс <span>⌄</span></summary>
                            <div class="admin-edit-popover">
                                <form method="POST" action="{{ route('admin.tariffs.update', $tariff) }}" class="admin-form-grid">
                                    @csrf @method('PATCH')
                                    <label>Название<input name="name" value="{{ $tariff->name }}" required></label>
                                    <label>Цена за час<input type="number" name="price_per_hour" value="{{ $tariff->price_per_hour }}" min="1" step="0.01" required></label>
                                    <label class="admin-form-wide">Описание<textarea name="description" rows="2">{{ $tariff->description }}</textarea></label>
                                    <label class="admin-checkbox-label"><input type="checkbox" name="is_active" value="1" @checked($tariff->is_active)> Активен</label>
                                    <div class="admin-form-wide"><button class="admin-save-button" type="submit">Сохранить класс</button></div>
                                </form>
                                <form method="POST" action="{{ route('admin.tariffs.destroy', $tariff) }}" onsubmit="return confirm('Удалить класс оборудования?')">
                                    @csrf @method('DELETE')
                                    <button class="admin-danger-button" type="submit">Удалить класс</button>
                                </form>
                            </div>
                        </details>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="admin-panel-section" id="admin-users">
            <div class="admin-section-heading">
                <div>
                    <div class="section-kicker">04 / COMMUNITY</div>
                    <h2>ПОСЛЕДНИЕ <span>ПОЛЬЗОВАТЕЛИ</span></h2>
                    <p class="admin-section-description">Недавно зарегистрированные клиентские аккаунты.</p>
                </div>
                <span class="admin-section-count">{{ $stats['users'] }} клиентов</span>
            </div>
            @if($recentUsers->count())
                <div class="admin-user-grid">
                    @foreach($recentUsers as $member)
                        <article class="admin-user-card">
                            <div class="admin-user-avatar">USER</div>
                            <div class="admin-user-info">
                                <strong>{{ $member->name }}</strong>
                                <span>{{ $member->email }}</span>
                            </div>
                            <div class="admin-user-meta">
                                <span>USER-{{ str_pad($member->id, 4, '0', STR_PAD_LEFT) }}</span>
                                <span>Регистрация: {{ $member->created_at->format('d.m.Y') }}</span>
                            </div>
                            <span class="admin-user-role">Клиент</span>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="admin-empty-state">Зарегистрированных клиентов пока нет.</div>
            @endif
        </section>
    </div>
</section>
@endsection
