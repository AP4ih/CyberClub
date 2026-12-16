@extends('layouts.app')
@section('title', 'Личный кабинет')

@section('content')
<section class="page-hero">
    <div class="container">
        <div class="section-kicker">PLAYER PROFILE / 05</div>
        <h1>ТВОЙ <span>КАБИНЕТ</span></h1>
        <p>Привет, {{ $user->name }}. Здесь отображаются твои бронирования по отдельным компьютерам.</p>
    </div>
</section>

<section class="section account-section">
    <div class="container">
        @if(session('success'))
            <div class="account-alert account-alert-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="account-alert account-alert-error">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <div class="account-top">
            <div class="profile-card">
                <div class="avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                <div><span class="form-kicker">PLAYER ACCOUNT</span><h2>{{ $user->name }}</h2><p>{{ $user->email }}</p></div>
                <span class="role-pill">{{ $user->isAdmin() ? 'ADMIN' : 'PLAYER' }}</span>
            </div>
            <a href="{{ route('booking.create') }}" class="btn btn-primary">Новое бронирование <span>↗</span></a>
        </div>

        <details class="account-profile-settings">
            <summary>Настройки профиля <span>Изменить имя, почту или пароль</span></summary>
            <form method="POST" action="{{ route('account.profile.update') }}" class="account-profile-form">
                @csrf @method('PATCH')
                <label>Имя
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="80" required>
                </label>
                <label>Электронная почта
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="160" required>
                </label>
                <div class="account-profile-divider">СМЕНА ПАРОЛЯ · НЕОБЯЗАТЕЛЬНО</div>
                <label>Текущий пароль
                    <input type="password" name="current_password" autocomplete="current-password" placeholder="Только если меняешь пароль">
                </label>
                <label>Новый пароль
                    <input type="password" name="password" autocomplete="new-password" minlength="8" placeholder="Минимум 8 символов">
                </label>
                <label>Повтори новый пароль
                    <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8">
                </label>
                <div class="account-profile-submit">
                    <button type="submit" class="account-action-button account-action-extend">Сохранить профиль</button>
                </div>
            </form>
        </details>

        <div class="account-metrics">
            <div class="account-metric"><span>ЗАВЕРШЁННЫХ СЕАНСОВ</span><strong>{{ $stats['visits'] }}</strong></div>
            <div class="account-metric"><span>ИГРОВОЕ ВРЕМЯ</span><strong>{{ intdiv($stats['minutes'], 60) }} ч.{{ ($stats['minutes'] % 60) ? ' ' . ($stats['minutes'] % 60) . ' мин.' : '' }}</strong></div>
            <div class="account-metric"><span>СУММА БРОНИРОВАНИЙ</span><strong>{{ number_format($stats['spent'], 0, ',', ' ') }} ₽</strong></div>
        </div>

        <div class="section-heading account-heading">
            <div><div class="section-kicker">SESSION HISTORY / 01</div><h2>МОИ <span>БРОНИРОВАНИЯ</span></h2></div>
            <span class="muted-count">{{ $bookings->count() }} записей</span>
        </div>

        @if($bookings->count())
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Номер</th><th>Игровое место</th><th>Дата и время</th><th>Длительность</th><th>Стоимость</th><th>Статус</th><th>Действия</th></tr></thead>
                    <tbody>
                    @foreach($bookings as $booking)
                        @php
                            $statusLabels = ['confirmed' => 'Подтверждено', 'in_progress' => 'Идёт сеанс', 'cancelled' => 'Отменено', 'completed' => 'Завершено'];
                            $minutes = (int) ($booking->duration_minutes ?: $booking->duration_hours * 60);
                            $canCancel = $booking->status === 'confirmed' && $booking->starts_at->isFuture();
                            $isLive = in_array($booking->status, ['confirmed', 'in_progress'], true) && $booking->starts_at->lte(now()) && $booking->ends_at->gt(now());
                        @endphp
                        <tr>
                            <td class="table-id">#{{ str_pad($booking->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td><strong>{{ $booking->computer?->name ?? 'Компьютер удалён' }}</strong><small>PC-{{ str_pad((string) ($booking->computer?->number ?? 0), 2, '0', STR_PAD_LEFT) }} · {{ $booking->tariff?->name ?? 'Класс не указан' }}</small></td>
                            <td>{{ $booking->starts_at->format('d.m.Y H:i') }}<small>до {{ ($booking->actual_ends_at ?? $booking->ends_at)->format('H:i') }}</small></td>
                            <td>{{ intdiv($minutes, 60) }} ч. {{ ($minutes % 60) ? ($minutes % 60) . ' мин.' : '' }}</td>
                            <td class="price-cell">{{ number_format((float) $booking->total_price, 0, ',', ' ') }} ₽</td>
                            <td><span class="status-pill status-{{ $booking->status }}">{{ $statusLabels[$booking->status] ?? $booking->status }}</span></td>
                            <td>
                                <div class="account-booking-actions">
                                    @php
                                        $canAddTime = ($booking->status === 'confirmed' && $booking->starts_at->isFuture()) || $isLive;
                                        $savedHourlyRate = (float) ($booking->hourly_rate ?? $booking->tariff?->price_per_hour ?? 0);
                                    @endphp
                                    @if($canAddTime)
                                        <form method="POST" action="{{ route('account.bookings.extend', $booking) }}" class="account-extend-form" onsubmit="return confirm('Добавить время к бронированию? Итоговая сумма будет увеличена.')">
                                            @csrf @method('PATCH')
                                            <button type="submit" name="extension_minutes" value="60" class="account-action-button account-action-extend">
                                                +1 ч. <small>+{{ number_format($savedHourlyRate, 0, ',', ' ') }} ₽</small>
                                            </button>
                                            <button type="submit" name="extension_minutes" value="120" class="account-action-button account-action-extend">
                                                +2 ч. <small>+{{ number_format($savedHourlyRate * 2, 0, ',', ' ') }} ₽</small>
                                            </button>
                                        </form>
                                    @endif
                                    @if($booking->status === 'confirmed' && $booking->starts_at->isFuture())
                                        <details class="account-reschedule-details">
                                            <summary>Перенести</summary>
                                            <form method="POST" action="{{ route('account.bookings.reschedule', $booking) }}" class="account-reschedule-form">
                                                @csrf @method('PATCH')
                                                <label>Новая дата и время
                                                    <input type="datetime-local" name="starts_at" step="1800" value="{{ $booking->starts_at->format('Y-m-d\\TH:i') }}" required>
                                                </label>
                                                <small>Компьютер и продолжительность сохранятся. Новое время проверяется на занятость.</small>
                                                <button type="submit" class="account-action-button account-action-reschedule">Сохранить время</button>
                                            </form>
                                        </details>
                                    @endif

                                    @if($canCancel)
                                        <form method="POST" action="{{ route('booking.cancel', $booking) }}" onsubmit="return confirm('Отменить это бронирование?')">@csrf @method('PATCH')<button class="account-action-button account-action-cancel" type="submit">Отменить</button></form>
                                    @elseif(in_array($booking->status, ['completed', 'cancelled'], true))
                                        <a class="account-action-button account-action-repeat" href="{{ route('account.bookings.repeat', $booking) }}">Повторить</a>
                                    @endif

                                    <a class="account-action-button account-action-print" href="{{ route('account.bookings.print', $booking) }}" target="_blank" rel="noopener">Печать</a>

                                    <details class="account-booking-details">
                                        <summary>Подробнее</summary>
                                        <div class="account-booking-detail-panel">
                                            <div><span>Номер брони</span><strong>#{{ str_pad($booking->id, 4, '0', STR_PAD_LEFT) }}</strong></div>
                                            <div><span>Компьютер</span><strong>{{ $booking->computer?->name ?? 'Компьютер удалён' }} · PC-{{ str_pad((string) ($booking->computer?->number ?? 0), 2, '0', STR_PAD_LEFT) }}</strong></div>
                                            @if($booking->computer)
                                                <div><span>Процессор</span><strong>{{ $booking->computer->cpu ?: 'Не указан' }}</strong></div>
                                                <div><span>Видеокарта</span><strong>{{ $booking->computer->gpu ?: 'Не указана' }}</strong></div>
                                                <div><span>Оперативная память</span><strong>{{ $booking->computer->ram ?: 'Не указана' }}</strong></div>
                                                <div><span>Монитор</span><strong>{{ $booking->computer->monitor ?: 'Не указан' }}</strong></div>
                                            @endif
                                            <div><span>Цена за час</span><strong>{{ number_format((float) ($booking->hourly_rate ?? $booking->tariff?->price_per_hour ?? 0), 2, ',', ' ') }} ₽</strong></div>
                                            @if((float) $booking->day_discount_amount > 0)
                                                <div><span>Дневная скидка 20%</span><strong>−{{ number_format((float) $booking->day_discount_amount, 2, ',', ' ') }} ₽</strong></div>
                                            @endif
                                            @if($booking->promo_code)
                                                <div><span>Промокод</span><strong>{{ $booking->promo_code }}@if((float) $booking->discount_amount > 0) · скидка {{ number_format((float) $booking->discount_amount, 2, ',', ' ') }} ₽@elseif((int) $booking->bonus_minutes > 0) · +{{ $booking->bonus_minutes }} мин.@endif</strong></div>
                                            @endif
                                            <div><span>Создано</span><strong>{{ $booking->created_at->format('d.m.Y H:i') }}</strong></div>
                                            @if($booking->comment)
                                                <div class="detail-comment"><span>Комментарий</span><strong>{{ $booking->comment }}</strong></div>
                                            @endif
                                        </div>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state empty-large"><span>⌁</span><h3>Пока нет бронирований</h3><p>Выбери один игровой компьютер и запланируй первый сеанс.</p><a class="btn btn-primary" href="{{ route('booking.create') }}">Забронировать место ↗</a></div>
        @endif
    </div>
</section>
@endsection

@push('styles')
<style>
.account-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:22px 0 42px}.account-metric{padding:17px 19px;background:#151a20;border:1px solid rgba(180,195,210,.13);border-radius:6px}.account-metric span{display:block;color:#87939f;font:800 8px var(--display);letter-spacing:1px}.account-metric strong{display:block;margin-top:8px;color:#c7ff45;font:800 23px var(--display)}.account-booking-actions{display:flex;flex-wrap:wrap;align-items:center;justify-content:flex-end;gap:7px}.account-booking-actions form{margin:0}.table-action.danger{color:#e98b9a;border-color:rgba(233,139,154,.2)}.status-in_progress{color:#7ed8e2;background:rgba(126,216,226,.1)}@media(max-width:760px){.account-metrics{grid-template-columns:1fr;margin:15px 0 30px}.account-booking-actions{justify-content:flex-start}}

.account-alert{padding:11px 14px;margin-bottom:16px;border-radius:6px;font-size:11px}
.account-alert-success{color:#c7ff45;background:rgba(199,255,69,.07);border:1px solid rgba(199,255,69,.28)}
.account-alert-error{color:#ff9baa;background:rgba(255,105,130,.07);border:1px solid rgba(255,105,130,.28)}
.account-booking-actions{display:flex;flex-wrap:wrap;align-items:center;justify-content:flex-start;gap:6px;min-width:130px}
.account-booking-actions form{margin:0}
.account-extend-form{display:flex;gap:4px}
.account-action-button{display:inline-flex;align-items:center;justify-content:center;padding:6px 8px;border-radius:4px;border:1px solid rgba(155,174,204,.2);background:#121a27;color:#cbd5e1;font-size:9px;font-weight:800;text-decoration:none;white-space:nowrap;cursor:pointer}
.account-action-button:hover{border-color:rgba(199,255,69,.4);color:#c7ff45}
.account-action-extend{border-color:rgba(199,255,69,.3);background:rgba(199,255,69,.08);color:#c7ff45}
.account-action-cancel{color:#e98b9a;border-color:rgba(233,139,154,.25)}
.account-action-repeat{color:#7ed8e2;border-color:rgba(126,216,226,.25)}
.account-booking-details{position:relative;flex-basis:100%}
.account-booking-details>summary{display:inline-block;color:#91a0b5;font-size:9px;cursor:pointer;list-style:none;padding:4px 0}
.account-booking-details>summary::-webkit-details-marker{display:none}
.account-booking-details>summary:after{content:"⌄";margin-left:5px;color:#c7ff45}
.account-booking-detail-panel{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px 12px;min-width:270px;max-width:360px;margin-top:7px;padding:11px;border:1px solid rgba(155,174,204,.18);border-radius:6px;background:#0d1420;white-space:normal}
.account-booking-detail-panel>div{min-width:0}
.account-booking-detail-panel span,.account-booking-detail-panel strong{display:block}
.account-booking-detail-panel span{color:#78869a;font-size:8px;margin-bottom:3px}
.account-booking-detail-panel strong{color:#dce4ef;font-size:9px;font-weight:600;overflow-wrap:anywhere}
.account-booking-detail-panel .detail-comment{grid-column:1/-1}
.account-booking-actions .table-action.danger{color:#e98b9a;border-color:rgba(233,139,154,.2)}
@media(max-width:760px){
 .account-booking-actions{justify-content:flex-start}
 .account-booking-detail-panel{min-width:240px;max-width:min(340px,75vw)}
}


.account-extend-form{display:flex;flex-wrap:wrap;gap:5px}
.account-action-extend{display:flex;flex-direction:column;align-items:center;gap:2px;min-width:70px}
.account-action-extend small{font-size:8px;font-weight:600;opacity:.85}
.account-reschedule-details{position:relative;flex-basis:100%}
.account-reschedule-details>summary{display:inline-block;padding:5px 0;color:#8ed8e1;font-size:9px;font-weight:700;cursor:pointer;list-style:none}
.account-reschedule-details>summary::-webkit-details-marker{display:none}
.account-reschedule-details>summary:after{content:"⌄";margin-left:5px}
.account-reschedule-form{display:grid;gap:8px;max-width:280px;padding:10px;border:1px solid rgba(142,216,225,.2);border-radius:6px;background:#0d1420}
.account-reschedule-form label{display:grid;gap:5px;color:#aab5c5;font-size:9px;font-weight:700}
.account-reschedule-form input{width:100%;min-width:0;padding:8px 9px;border:1px solid rgba(155,174,204,.2);border-radius:5px;background:#090f18;color:#e5ebf3;font-size:10px}
.account-reschedule-form input:focus{outline:none;border-color:#8ed8e1}
.account-reschedule-form>small{color:#77869b;font-size:8px;line-height:1.4}
.account-action-reschedule{justify-self:start;color:#8ed8e1;border-color:rgba(142,216,225,.3)}
@media(max-width:760px){.account-reschedule-form{max-width:100%}}


.account-profile-settings{margin:-8px 0 24px;border:1px solid rgba(155,174,204,.17);border-radius:7px;background:#111827}
.account-profile-settings>summary{display:flex;align-items:center;gap:10px;padding:12px 15px;color:#dce4ef;font-size:10px;font-weight:800;cursor:pointer;list-style:none}
.account-profile-settings>summary::-webkit-details-marker{display:none}
.account-profile-settings>summary:before{content:"＋";display:grid;place-items:center;width:22px;height:22px;border:1px solid rgba(199,255,69,.3);border-radius:5px;color:#c7ff45;font-size:14px}
.account-profile-settings>summary span{margin-left:auto;color:#8290a6;font-size:9px;font-weight:500}
.account-profile-settings[open]>summary{border-bottom:1px solid rgba(155,174,204,.12)}
.account-profile-form{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;padding:15px}
.account-profile-form label{display:grid;gap:6px;color:#aeb9ca;font-size:9px;font-weight:700}
.account-profile-form input{width:100%;min-width:0;padding:9px 10px;border:1px solid rgba(155,174,204,.2);border-radius:5px;background:#0a101a;color:#e6ebf3;font-size:10px}
.account-profile-form input:focus{outline:none;border-color:#c7ff45}
.account-profile-divider{grid-column:1/-1;margin-top:5px;padding-top:11px;border-top:1px solid rgba(155,174,204,.12);color:#8290a6;font-size:8px;font-weight:800;letter-spacing:.7px}
.account-profile-submit{display:flex;align-items:end}
.account-action-print{color:#b5c3d8;border-color:rgba(181,195,216,.22)}
@media(max-width:760px){
 .account-profile-form{grid-template-columns:1fr}
 .account-profile-divider{grid-column:auto}
 .account-profile-settings>summary{flex-wrap:wrap}
 .account-profile-settings>summary span{width:100%;margin-left:32px}
}


.account-profile-settings{margin:-8px 0 24px;border:1px solid rgba(155,174,204,.17);border-radius:7px;background:#111827}
.account-profile-settings>summary{display:flex;align-items:center;gap:10px;padding:12px 15px;color:#dce4ef;font-size:10px;font-weight:800;cursor:pointer;list-style:none}
.account-profile-settings>summary::-webkit-details-marker{display:none}
.account-profile-settings>summary:before{content:"＋";display:grid;place-items:center;width:22px;height:22px;border:1px solid rgba(199,255,69,.3);border-radius:5px;color:#c7ff45;font-size:14px}
.account-profile-settings>summary span{margin-left:auto;color:#8290a6;font-size:9px;font-weight:500}
.account-profile-settings[open]>summary{border-bottom:1px solid rgba(155,174,204,.12)}
.account-profile-form{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;padding:15px}
.account-profile-form label{display:grid;gap:6px;color:#aeb9ca;font-size:9px;font-weight:700}
.account-profile-form input{width:100%;min-width:0;padding:9px 10px;border:1px solid rgba(155,174,204,.2);border-radius:5px;background:#0a101a;color:#e6ebf3;font-size:10px}
.account-profile-form input:focus{outline:none;border-color:#c7ff45}
.account-profile-divider{grid-column:1/-1;margin-top:5px;padding-top:11px;border-top:1px solid rgba(155,174,204,.12);color:#8290a6;font-size:8px;font-weight:800;letter-spacing:.7px}
.account-profile-submit{display:flex;align-items:end}
.account-action-print{color:#b5c3d8;border-color:rgba(181,195,216,.22)}
@media(max-width:760px){
 .account-profile-form{grid-template-columns:1fr}
 .account-profile-divider{grid-column:auto}
 .account-profile-settings>summary{flex-wrap:wrap}
 .account-profile-settings>summary span{width:100%;margin-left:32px}
}

</style>
@endpush
