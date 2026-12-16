@extends('layouts.app')
@section('title', 'Бронирование')

@section('content')
@php
    $zoneMeta = [
        'CORE' => ['title' => 'CORE', 'subtitle' => 'MAIN ARENA', 'description' => 'Основная игровая зона', 'price' => 150, 'class' => 'core'],
        'PRO'  => ['title' => 'PRO', 'subtitle' => 'PERFORMANCE', 'description' => 'Повышенная производительность', 'price' => 220, 'class' => 'pro'],
        'VIP'  => ['title' => 'VIP', 'subtitle' => 'PRIVATE LOUNGE', 'description' => 'Отдельные премиальные места', 'price' => 300, 'class' => 'vip'],
    ];
    $selectedTime = $selectedStart->format('H:i');
    $selectedHour = (int) $selectedStart->format('H');
    $activePeriod = ($selectedHour >= 19 || $selectedHour < 6) ? 'night' : 'day';
@endphp

<div class="reservation-app">
    <header class="reservation-topbar">
        <a class="reservation-brand" href="{{ route('home') }}">
            <span class="reservation-brand-mark">C</span>
            <span><strong>CYBER<span>CLUB</span></strong><small>BOOKING PORTAL</small></span>
        </a>
        <div class="reservation-topbar-center"><span class="topbar-live-dot"></span><span>CYBERCLUB ARENA</span><i></i><span>OPEN 24/7</span><i></i><span>{{ $computers->count() }} STATIONS</span></div>
        <div class="reservation-user-links">
            @auth
                <a href="{{ route('account') }}"><span class="top-link-icon">▤</span> Мои брони</a>
                <span class="reservation-user-name">{{ auth()->user()->name }}</span>
                <span class="reservation-user-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
            @else
                <a href="{{ route('login') }}">Войти</a>
                <a href="{{ route('register') }}">Регистрация</a>
            @endauth
        </div>
    </header>

    @if($computers->count())
        <form id="booking-form" class="reservation-workspace" method="POST" action="{{ route('booking.store') }}"
              data-availability-url="{{ route('booking.availability') }}" data-time-slots-url="{{ route('booking.time-slots') }}">
            @csrf
            <input type="hidden" name="computer_id" id="computer_id" value="{{ $selectedComputerId ?? '' }}">
            <input type="hidden" name="starts_at" id="starts_at" value="{{ $selectedStart->format('Y-m-d\\TH:i') }}">

            <aside class="portal-panel portal-controls">
                <div class="portal-panel-heading">
                    <span class="portal-overline">BOOKING PORTAL / 01</span>
                    <h1>Бронирование</h1>
                    <p>Выбери один компьютер, дату и время сеанса</p>
                </div>

                <div class="club-selector">
                    <span class="control-caption">ИГРОВОЙ КЛУБ</span>
                    <div class="club-selector-value"><span class="club-mini-mark">C</span><span><strong>CyberClub Arena</strong><small>Основной игровой зал</small></span><b>⌄</b></div>
                </div>

                <div class="portal-control-block">
                    <label class="control-caption" for="booking_date">ДАТА ПОСЕЩЕНИЯ</label>
                    <input class="portal-date-input" type="date" id="booking_date" value="{{ $selectedStart->format('Y-m-d') }}" min="{{ now()->format('Y-m-d') }}" max="{{ now()->addDays(6)->format('Y-m-d') }}" required>
                </div>

                <div class="portal-control-block">
                    <div class="slots-heading"><span class="control-caption">ВРЕМЯ НАЧАЛА</span><span class="slots-timezone">ШАГ 30 МИН.</span></div>
                    <div class="period-switch" role="group" aria-label="Период дня">
                        <button type="button" class="period-button {{ $activePeriod === 'day' ? 'is-active' : '' }}" data-period-choice="day">☼ ДЕНЬ · 06:00–18:30</button>
                        <button type="button" class="period-button {{ $activePeriod === 'night' ? 'is-active' : '' }}" data-period-choice="night">☾ НОЧЬ · 19:00–05:30</button>
                    </div>
                    <div class="time-slots" id="time-slots">
                        @foreach($timeSlots as $slot)
                            <button type="button" class="time-slot" data-time="{{ $slot['time'] }}" data-period="{{ $slot['period'] }}" data-available="0" disabled aria-label="{{ $slot['time'] }} — проверка доступности">
                                <span>{{ $slot['time'] }}</span><small class="time-slot-count">—</small><i></i>
                            </button>
                        @endforeach
                    </div>
                    <p class="control-hint" id="time-hint">Проверяем свободное время…</p>
                </div>

                <div class="portal-control-block duration-control">
                    <label class="control-caption" for="duration_minutes">ПРОДОЛЖИТЕЛЬНОСТЬ</label>
                    <select name="duration_minutes" id="duration_minutes" class="portal-select" required>
                        @for($minutes = 30; $minutes <= 720; $minutes += 30)
                            @php
                                $hoursPart = intdiv($minutes, 60);
                                $minutesPart = $minutes % 60;
                                $durationLabel = $hoursPart > 0 ? $hoursPart . ' ч.' : '';
                                $durationLabel .= $minutesPart > 0 ? ($hoursPart > 0 ? ' ' : '') . $minutesPart . ' мин.' : '';
                            @endphp
                            <option value="{{ $minutes }}" {{ $durationMinutes === $minutes ? 'selected' : '' }}>{{ $durationLabel }}</option>
                        @endfor
                    </select>
                    <p class="control-hint">От 30 минут до 12 часов</p>
                    <p class="control-hint day-rate-hint">Дневные часы 06:00–19:00 — скидка 20%</p>
                </div>


                <div class="portal-control-block promo-control">
                    <label class="control-caption" for="promo-code">ПРОМОКОД <span class="optional">НЕОБЯЗАТЕЛЬНО</span></label>
                    <div class="promo-entry">
                        <input type="text" name="promo_code" id="promo-code" maxlength="32"
                               value="{{ old('promo_code') }}" placeholder="Например, START5" autocomplete="off" autocapitalize="characters">
                        <button type="button" id="promo-apply">Применить</button>
                    </div>
                    <p class="control-hint" id="promo-message">START5 — скидка 5% · NIGHT10 — скидка 10% · EXTRA30 — +30 минут</p>
                </div>

                <div class="portal-control-block comment-control">
                    <label class="control-caption" for="booking-comment">КОММЕНТАРИЙ <span class="optional">НЕОБЯЗАТЕЛЬНО</span></label>
                    <textarea name="comment" id="booking-comment" rows="2" maxlength="500" placeholder="Пожелания к бронированию">{{ old('comment') }}</textarea>
                </div>

                <div class="portal-help"><span class="help-mark">i</span><p>Одна бронь — один компьютер. Занятое место нельзя забронировать на пересекающееся время.</p></div>
            </aside>

            <section class="arena-panel">
                <div class="arena-panel-heading">
                    <div><span class="portal-overline">STATION SELECTOR / 02</span><h2>Игровой зал <span>CyberClub</span></h2><p>Нажми на один компьютер, чтобы выбрать его</p></div>
                    <div class="arena-counter"><strong>{{ $computers->count() }}</strong><span>ИГРОВЫХ<br>СТАНЦИЙ</span></div>
                </div>
                <div class="availability-summary" aria-live="polite">
                    <span>Свободно <strong id="availability-free">—</strong></span>
                    <span>Занято <strong id="availability-busy">—</strong></span>
                    <span>Недоступно <strong id="availability-unavailable">—</strong></span>
                    <small id="availability-updated">Ожидание проверки</small>
                </div>

                <div class="arena-map" aria-label="Интерактивная схема игровых мест">
                    <div class="arena-map-grid"></div>
                    <div class="arena-map-topline"><span><i></i> ВХОД / РЕСЕПШЕН</span><span>CYBERCLUB · ARENA MAP</span></div>

                    @foreach($zoneMeta as $zoneKey => $meta)
                        @php $stations = $stationGroups[$zoneKey] ?? collect(); @endphp
                        @if($stations->isNotEmpty())
                            <section class="station-zone station-zone-{{ $meta['class'] }}">
                                <div class="station-zone-heading"><span class="zone-indicator"></span><span class="zone-name">{{ $meta['title'] }}</span><span class="zone-divider"></span><span class="zone-subtitle">{{ $meta['subtitle'] }}</span><span class="zone-price">{{ number_format((float) ($stations->first()->tariff?->price_per_hour ?? $meta['price']), 0, ',', ' ') }} ₽ / ЧАС</span></div>
                                <div class="station-cluster station-cluster-{{ $meta['class'] }}">
                                    @foreach($stations as $computer)
                                        @php
                                            $tariff = $computer->tariff;
                                            $isOffline = $computer->status !== 'active' || !$tariff || !$tariff->is_active;
                                            $isMaintenance = $computer->status === 'maintenance';
                                            $number = str_pad($computer->number, 2, '0', STR_PAD_LEFT);
                                        @endphp
                                        <button type="button" class="station-node station-{{ $meta['class'] }} {{ $isOffline ? ($isMaintenance ? 'is-service' : 'is-unavailable') : 'is-free' }}"
                                                data-station data-id="{{ $computer->id }}" data-number="{{ $number }}" data-name="{{ $computer->name }}"
                                                data-class="{{ $zoneKey }}" data-zone="{{ $computer->zone }}" data-price="{{ $tariff?->price_per_hour ?? 0 }}"
                                                data-cpu="{{ $computer->cpu }}" data-gpu="{{ $computer->gpu }}" data-ram="{{ $computer->ram }}"
                                                data-monitor="{{ $computer->monitor }}" data-description="{{ $computer->description }}"
                                                data-status="{{ $computer->status }}" data-available="{{ $isOffline ? '0' : '1' }}"
                                                aria-label="Компьютер {{ $number }} — {{ $zoneKey }}" aria-pressed="false"
                                                {{ $isOffline ? 'disabled' : '' }}>
                                            <span class="station-icon" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><circle class="station-icon-ring" cx="16" cy="13" r="10.5"/><rect class="station-monitor" x="10.5" y="9" width="11" height="8" rx="1.4"/><path class="station-stand" d="M16 17.5V21M12.5 23H19.5"/></svg></span>
                                            <span class="station-number">{{ $number }}</span>
                                            <span class="station-state">{{ $isOffline ? ($isMaintenance ? 'СЕРВИС' : 'НЕДОСТУПЕН') : 'СВОБОДЕН' }}</span>
                                            <span class="station-status-light"></span>
                                        </button>
                                    @endforeach
                                </div>
                            </section>
                        @endif
                    @endforeach

                    <div class="arena-floor-label"><span>← ПРОХОД →</span><span class="floor-lounge"><i></i> ЗОНА ОТДЫХА / НАПИТКИ <i></i></span><span>← ПРОХОД →</span></div>
                </div>

                <div class="arena-bottom">
                    <div class="zone-legend"><span class="legend-caption">ИГРОВЫЕ ЗОНЫ</span><span><i class="legend-zone-dot dot-core"></i> CORE</span><span><i class="legend-zone-dot dot-pro"></i> PRO</span><span><i class="legend-zone-dot dot-vip"></i> VIP</span></div>
                    <div class="status-legend"><span><i class="status-dot status-free"></i> Свободен</span><span><i class="status-dot status-selected"></i> Выбран</span><span><i class="status-dot status-busy"></i> Занят</span><span><i class="status-dot status-service"></i> Сервис</span></div>
                </div>
                <p class="arena-feedback" id="availability-message" aria-live="polite">Проверяем доступность игровых мест на выбранную дату и время.</p>
            </section>

            <aside class="portal-panel reservation-cart">
                <div class="cart-heading"><div><span class="portal-overline">YOUR SESSION / 03</span><h2>Моя бронь</h2></div><span class="cart-count" id="cart-count">0</span></div>
                <div class="cart-empty" id="cart-empty"><span class="cart-empty-icon">⌖</span><strong>Компьютер не выбран</strong><p>Нажми на свободный компьютер на схеме зала.</p></div>
                <div class="cart-selected" id="cart-selected" hidden>
                    <div class="single-pc-card">
                        <div class="single-pc-title" id="selected-pc-title">PC-00</div>
                        <div class="single-pc-subtitle" id="selected-pc-subtitle">CORE · Основной зал</div>
                        <div class="single-pc-status is-free" id="selected-pc-status">● СВОБОДЕН</div>
                        <div class="single-pc-specs" id="selected-pc-specs"></div>
                    </div>
                    <div class="cart-booking-time"><span class="cart-mini-calendar">▦</span><div><strong id="cart-date">Дата не выбрана</strong><small id="cart-time">Время не выбрано</small></div></div>
                    <div class="cart-duration-line"><span>Продолжительность</span><strong id="cart-duration">2 часа</strong></div>
                    <div class="cart-rate-line"><span>Стоимость за час</span><strong id="cart-rate">— ₽</strong></div>
                    <div class="cart-rate-line" id="promo-summary-row" hidden><span id="promo-summary-label">Промокод</span><strong id="promo-summary-value"></strong></div>
                </div>
                <div class="cart-footer">
                    <div class="cart-total"><span>ОБЩАЯ СТОИМОСТЬ</span><strong id="price-total">— <small>₽</small></strong><small id="price-details">Выбери один компьютер, чтобы увидеть стоимость</small></div>
                    @auth
                        <button class="cart-submit" id="booking-submit" type="submit" disabled><span>Забронировать компьютер</span><b>↗</b></button>
                    @else
                        <a class="cart-submit" id="booking-submit" href="{{ route('login') }}"><span>Войти, чтобы забронировать</span><b>↗</b></a>
                    @endauth
                    <p class="cart-note"><i>✓</i> После оформления компьютер сразу блокируется на выбранный интервал. Оплата онлайн не списывается.</p>
                    @auth
                        <a class="cart-account-link" href="{{ route('account') }}">История и управление бронями <span>→</span></a>
                    @else
                        <a class="cart-account-link" href="{{ route('register') }}">Создать аккаунт <span>→</span></a>
                    @endauth
                </div>
            </aside>
        </form>
    @else
        <div class="portal-empty">Игровые места пока не добавлены. Обратитесь к администратору.</div>
    @endif
</div>
@endsection

@push('styles')
<style>
.booking-input-bin{display:none!important}
/* Booking workspace keeps the selected reference's three-panel reservation layout. */
body.booking-screen{background:#0b0d11}body.booking-screen:before,body.booking-screen .ambient{display:none}body.booking-screen .site-header,body.booking-screen .site-footer{display:none}body.booking-screen main{min-height:100vh}body.booking-screen .flash{display:block;width:min(100% - 36px,1800px);margin:10px auto 0}
.reservation-app{--portal-bg:#171a1f;--portal-panel:#1b1f25;--portal-panel-2:#20252c;--portal-line:rgba(190,204,220,.12);--portal-muted:#89939f;--portal-lime:#c7ff45;--portal-cyan:#63d7e5;--portal-violet:#b69bff;min-height:100vh;color:#eef2f6;background:#171a1f;font-family:var(--font);display:flex;flex-direction:column}
.reservation-topbar{min-height:66px;display:flex;align-items:center;justify-content:space-between;gap:20px;padding:0 25px;background:#111419;border-bottom:1px solid rgba(255,255,255,.055)}
.reservation-brand{display:flex;align-items:center;gap:10px;min-width:205px}.reservation-brand-mark{width:33px;height:33px;display:grid;place-items:center;border:1px solid var(--portal-lime);color:var(--portal-lime);font:800 17px var(--display);transform:skew(-6deg)}.reservation-brand strong{display:block;font:800 14px var(--display);letter-spacing:1.2px;line-height:1.2}.reservation-brand strong span{color:var(--portal-lime)}.reservation-brand small{display:block;margin-top:3px;color:#7f8996;font-size:8px;letter-spacing:2.3px;font-weight:800}
.reservation-topbar-center{display:flex;align-items:center;gap:11px;color:#c2cad4;font:700 10px var(--display);letter-spacing:1px}.reservation-topbar-center i{height:15px;width:1px;background:#3a414b}.topbar-live-dot{width:7px;height:7px;border-radius:50%;background:var(--portal-lime);box-shadow:0 0 12px rgba(199,255,69,.8)}.reservation-user-links{display:flex;align-items:center;gap:17px;color:#aeb8c4;font-size:11px;font-weight:700}.reservation-user-links a{display:flex;align-items:center;gap:7px}.reservation-user-links a:hover,.cart-account-link:hover{color:var(--portal-lime)}.top-link-icon{color:var(--portal-lime);font-size:14px}.reservation-user-name{color:#dbe1e8}.reservation-user-avatar{width:29px;height:29px;border-radius:50%;display:grid;place-items:center;background:#29313b;border:1px solid #46515e;color:var(--portal-lime);font-weight:800}
.reservation-workspace{width:100%;flex:1;display:grid;grid-template-columns:245px minmax(450px,1fr) 292px;gap:13px;padding:14px;min-height:calc(100vh - 66px)}.portal-panel{background:var(--portal-panel);border:1px solid var(--portal-line);border-radius:7px;min-width:0}.portal-controls{padding:20px 17px;display:flex;flex-direction:column;gap:22px}.portal-overline{color:var(--portal-lime);font:800 8px var(--display);letter-spacing:1.7px}.portal-panel-heading h1{font:700 21px var(--display);letter-spacing:-.7px;margin:7px 0 4px}.portal-panel-heading p{color:var(--portal-muted);font-size:10px;line-height:1.55;margin:0}.club-selector{padding-bottom:17px;border-bottom:1px solid var(--portal-line)}.control-caption{display:block;color:#929da9;font:800 8px var(--display);letter-spacing:1.1px;margin-bottom:9px}.club-selector-value{display:flex;align-items:center;gap:9px;padding:9px 8px;border:1px solid var(--portal-line);border-radius:4px;background:#171b20}.club-mini-mark{width:27px;height:27px;display:grid;place-items:center;border:1px solid rgba(199,255,69,.6);color:var(--portal-lime);font:800 12px var(--display)}.club-selector-value strong,.club-selector-value small{display:block}.club-selector-value strong{font-size:10px}.club-selector-value small{color:var(--portal-muted);font-size:8px;margin-top:2px}.club-selector-value b{margin-left:auto;color:#78828e;font-size:15px}.portal-control-block{min-width:0}.portal-date-input,.portal-select{width:100%;height:38px;padding:0 10px;border:1px solid var(--portal-line);border-radius:4px;background:#13171c;color:#e9eef4;font-size:11px;outline:none;color-scheme:dark}.portal-date-input:focus,.portal-select:focus{border-color:var(--portal-lime)}.slots-heading{display:flex;align-items:center;justify-content:space-between;gap:6px}.slots-heading .control-caption{margin:0 0 9px}.slots-timezone{color:#64707d;font-size:7px;letter-spacing:.6px}.period-switch{display:grid;grid-template-columns:1fr 1fr;gap:5px;margin-bottom:9px}.period-button{height:28px;border:1px solid var(--portal-line);border-radius:3px;background:#15191e;color:#8f9aa6;font-size:9px;cursor:pointer}.period-button.is-active{border-color:rgba(199,255,69,.55);background:rgba(199,255,69,.08);color:var(--portal-lime)}.time-slots{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;max-height:260px;overflow:auto;padding-right:2px}.time-slot{display:flex;justify-content:space-between;align-items:center;gap:4px;min-width:0;height:30px;padding:0 7px;border:1px solid var(--portal-line);border-radius:3px;background:#14181d;color:#c0c9d2;font:700 9px var(--display);cursor:pointer}.time-slot .time-slot-count{font:700 7px var(--display);color:#78838f;margin-left:auto}.time-slot i{width:5px;height:5px;border-radius:50%;background:#8abf4a;box-shadow:0 0 6px rgba(138,191,74,.3);flex:none}.time-slot:hover:not(:disabled),.time-slot.is-active{border-color:var(--portal-lime);color:var(--portal-lime);background:rgba(199,255,69,.08)}.time-slot.is-active i{background:var(--portal-lime);box-shadow:0 0 8px var(--portal-lime)}.time-slot.is-slot-full{border-color:rgba(242,116,137,.22);color:#805d68}.time-slot.is-slot-full .time-slot-count{color:#d27c8c}.time-slot.is-slot-full i{background:#d36c80;box-shadow:0 0 6px rgba(211,108,128,.22)}.time-slot:disabled{opacity:.25;cursor:not-allowed;text-decoration:line-through}.control-hint{color:#66717d;font-size:8px;margin:7px 0 0}.duration-control{margin-top:-4px}.portal-help{display:flex;align-items:flex-start;gap:8px;padding:10px;border:1px solid rgba(99,215,229,.15);background:rgba(99,215,229,.035);border-radius:4px;margin-top:auto}.help-mark{width:14px;height:14px;flex:none;display:grid;place-items:center;border-radius:50%;background:rgba(99,215,229,.15);color:var(--portal-cyan);font-size:9px;font-weight:800}.portal-help p{color:#84909c;font-size:8px;line-height:1.5;margin:0}.comment-control textarea{width:100%;min-height:54px;resize:vertical;padding:8px 9px;background:#13171c;border:1px solid var(--portal-line);border-radius:4px;color:#e9eef4;font:10px var(--font);outline:none}.comment-control textarea:focus{border-color:var(--portal-lime)}.comment-control .optional{font:500 7px var(--font);letter-spacing:0;color:#697581}
.arena-panel{min-width:0;display:flex;flex-direction:column;padding:13px 14px 9px}.arena-panel-heading{display:flex;justify-content:space-between;align-items:center;gap:15px;padding:0 3px 12px}.arena-panel-heading h2{font:700 19px var(--display);margin:5px 0 3px;letter-spacing:-.5px}.arena-panel-heading h2 span{color:var(--portal-lime)}.arena-panel-heading p{margin:0;color:var(--portal-muted);font-size:9px}.arena-counter{display:flex;align-items:center;gap:8px;padding:6px 10px;border:1px solid var(--portal-line);border-radius:4px}.arena-counter strong{color:var(--portal-lime);font:800 20px var(--display)}.arena-counter span{color:#86919d;font:700 7px/1.45 var(--display);letter-spacing:.7px}.arena-map{position:relative;isolation:isolate;overflow:hidden;flex:1;min-height:570px;padding:15px 18px 12px;border:1px solid rgba(190,204,220,.13);border-radius:7px;background:linear-gradient(145deg,#1a1f25,#171b21 72%,#15191f);display:flex;flex-direction:column;justify-content:space-between}.arena-map-grid{position:absolute;inset:0;z-index:-1;opacity:.28;pointer-events:none;background-image:linear-gradient(rgba(255,255,255,.025) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.025) 1px,transparent 1px);background-size:28px 28px}.arena-map-topline{display:flex;justify-content:space-between;gap:10px;padding:10px 12px;border:1px dashed rgba(190,204,220,.16);border-radius:4px;color:#87929e;font:700 8px var(--display);letter-spacing:1px}.arena-map-topline span:first-child{display:flex;align-items:center;gap:7px}.arena-map-topline i{width:6px;height:6px;border-radius:50%;background:var(--portal-lime)}.station-zone{width:100%;position:relative}.station-zone+.station-zone{margin-top:12px}.station-zone-heading{display:flex;align-items:center;gap:7px;margin:0 auto 7px;max-width:720px;color:#aeb8c4}.zone-indicator{width:6px;height:6px;border-radius:50%;background:var(--portal-lime);flex:none}.zone-name{color:var(--portal-lime);font:800 8px var(--display);letter-spacing:1px}.zone-divider{height:1px;background:rgba(190,204,220,.12);flex:1}.zone-subtitle{font:700 7px var(--display);letter-spacing:.7px;color:#7d8995}.zone-price{white-space:nowrap;color:#dce4eb;font:800 8px var(--display)}.station-zone-pro .zone-indicator{background:var(--portal-cyan);box-shadow:0 0 8px rgba(99,215,229,.38)}.station-zone-vip .zone-indicator{background:var(--portal-violet);box-shadow:0 0 8px rgba(182,155,255,.38)}.station-cluster{display:grid;justify-content:center;justify-items:center;align-items:start;gap:9px 13px;margin:0 auto}.station-cluster-core{grid-template-columns:repeat(8,minmax(34px,54px));width:min(100%,535px)}.station-cluster-pro{grid-template-columns:repeat(6,minmax(34px,54px));width:min(100%,400px)}.station-cluster-vip{grid-template-columns:repeat(4,minmax(34px,54px));width:min(100%,260px)}.station-node{--station-color:var(--portal-lime);min-width:0;width:100%;min-height:74px;padding:4px 2px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;border:1px solid rgba(160,178,195,.2);border-radius:5px;background:rgba(10,14,18,.28);cursor:pointer;transition:background .14s,border-color .14s,transform .14s}.station-node:hover:not(:disabled){background:rgba(255,255,255,.045);border-color:rgba(220,231,241,.18);transform:translateY(-2px)}.station-node:focus-visible{outline:2px solid var(--portal-lime);outline-offset:2px}.station-icon{width:32px;height:32px;display:grid;place-items:center;position:relative}.station-icon svg{width:29px;height:29px;overflow:visible}.station-icon-ring{stroke:var(--station-color);stroke-width:1.4;fill:rgba(255,255,255,.025)}.station-monitor{stroke:var(--station-color);stroke-width:1.25;fill:rgba(255,255,255,.03)}.station-stand{stroke:var(--station-color);stroke-width:1.35;stroke-linecap:round}.station-number{font:800 9px var(--display);letter-spacing:.4px;line-height:1.2;color:#e9eef4}.station-state{color:var(--station-color);font:800 6px var(--display);letter-spacing:.25px;white-space:nowrap;line-height:1.3}.station-status-light{display:block;width:18px;height:3px;margin-top:2px;border-radius:5px;background:var(--station-color);box-shadow:0 0 7px color-mix(in srgb,var(--station-color) 45%,transparent)}.station-pro{--station-color:var(--portal-cyan)}.station-vip{--station-color:var(--portal-violet)}.station-node.is-selected{background:rgba(199,255,69,.1);border-color:var(--portal-lime);box-shadow:0 0 15px rgba(199,255,69,.11),inset 0 0 0 1px rgba(199,255,69,.12)}.station-node.is-selected .station-icon-ring,.station-node.is-selected .station-monitor{stroke:var(--portal-lime)}.station-node.is-selected .station-stand,.station-node.is-selected .station-state{color:var(--portal-lime);stroke:var(--portal-lime)}.station-node.is-selected .station-status-light{background:var(--portal-lime)}.station-node.is-busy{--station-color:#e66d83;opacity:.62}.station-node.is-busy:hover:not(:disabled){border-color:rgba(230,109,131,.6)}.station-node.is-service{--station-color:#7a8490;cursor:not-allowed;opacity:.42}.station-node.is-unavailable{--station-color:#78828d;cursor:not-allowed;opacity:.32}.station-node:disabled{pointer-events:none}.arena-floor-label{display:grid;grid-template-columns:1fr 1.3fr 1fr;align-items:center;gap:10px;margin-top:12px;padding:10px 7px;border:1px dashed rgba(172,186,201,.17);border-radius:4px;color:#77828e;font:700 8px var(--display);letter-spacing:1px;text-align:center}.floor-lounge{display:flex;align-items:center;justify-content:center;gap:10px;color:#a0aab5}.floor-lounge i{height:1px;width:22px;background:#56616d}.arena-bottom{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 3px 5px}.zone-legend,.status-legend{display:flex;align-items:center;flex-wrap:wrap;gap:11px;color:#9aa5b0;font-size:8px}.legend-caption{color:#697581;font:800 7px var(--display);letter-spacing:1px}.legend-zone-dot,.status-dot{display:inline-block;width:6px;height:6px;margin-right:4px;border-radius:50%;vertical-align:middle}.dot-core{background:var(--portal-lime)}.dot-pro{background:var(--portal-cyan)}.dot-vip{background:var(--portal-violet)}.status-free{background:var(--portal-lime)}.status-selected{background:#e7ffad;box-shadow:0 0 8px var(--portal-lime)}.status-busy{background:#e66d83}.status-service{background:#7a8490}.arena-feedback{min-height:20px;margin:4px 4px 0;color:#87939f;font-size:8px}
.availability-summary{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:0 3px 10px;padding:8px 10px;border:1px solid rgba(180,195,210,.12);border-radius:5px;background:rgba(8,12,17,.4);color:#9ba6b1;font-size:9px}
.availability-summary strong{margin-left:4px;color:#eef3f6;font:800 11px var(--display)}
.availability-summary small{margin-left:auto;color:#74818d;font-size:8px}
.availability-summary span:first-child strong{color:var(--portal-lime)}.availability-summary span:nth-child(2) strong{color:#e66d83}.availability-summary span:nth-child(3) strong{color:#8793a0}

.reservation-cart{padding:19px 16px;display:flex;flex-direction:column}.cart-heading{display:flex;justify-content:space-between;align-items:center;margin-bottom:17px}.cart-heading h2{font:700 18px var(--display);margin:5px 0 0}.cart-count{width:27px;height:27px;display:grid;place-items:center;border-radius:50%;background:rgba(199,255,69,.12);color:var(--portal-lime);font:800 11px var(--display)}.cart-empty{min-height:205px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:14px;border:1px dashed rgba(180,195,210,.17);border-radius:5px}.cart-empty-icon{color:#66727e;font-size:34px;line-height:1;margin-bottom:13px}.cart-empty strong{font-size:11px}.cart-empty p{max-width:190px;color:#84909c;font-size:9px;line-height:1.5;margin:6px 0 0}.cart-booking-time{display:flex;align-items:center;gap:9px;margin-bottom:12px}.cart-mini-calendar{width:27px;height:27px;display:grid;place-items:center;border-radius:4px;background:#272d34;color:var(--portal-lime);font-size:14px}.cart-booking-time strong,.cart-booking-time small{display:block}.cart-booking-time strong{color:#e3e8ed;font-size:9px}.cart-booking-time small{margin-top:2px;color:#87929e;font-size:8px}.cart-duration-line,.cart-rate-line{display:flex;justify-content:space-between;gap:8px;margin:8px 0;color:#8a95a1;font-size:9px}.cart-duration-line strong,.cart-rate-line strong{color:#e1e7ed;font-size:9px}.cart-footer{margin-top:auto;border-top:1px solid var(--portal-line);padding-top:14px}.cart-total{display:flex;flex-direction:column;gap:3px;margin-bottom:15px}.cart-total>span{color:#8c97a3;font:800 8px var(--display);letter-spacing:1.1px}.cart-total>strong{color:var(--portal-lime);font:800 27px var(--display);line-height:1.2}.cart-total>strong small{font-size:13px}.cart-total>small{color:#78838f;font-size:8px}.cart-submit{width:100%;height:42px;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:0 13px;border:1px solid var(--portal-lime);border-radius:3px;background:var(--portal-lime);color:#171b11;font-size:10px;font-weight:900;cursor:pointer;transition:.15s}.cart-submit b{font-size:16px}.cart-submit:hover:not(:disabled){background:#dbff87;box-shadow:0 0 20px rgba(199,255,69,.13)}.cart-submit:disabled{opacity:.35;cursor:not-allowed}.cart-note{margin:9px 0 0;color:#7b8792;font-size:8px;line-height:1.45}.cart-note i{color:var(--portal-lime);font-style:normal;margin-right:4px}.cart-account-link{display:flex;justify-content:space-between;gap:8px;margin-top:14px;padding-top:11px;border-top:1px solid var(--portal-line);color:#9ba6b1;font-size:8px}.portal-empty{margin:30px;padding:60px;text-align:center;color:#9ba6b1;border:1px dashed var(--portal-line)}[hidden]{display:none!important}
.single-pc-card{padding:13px;background:#11161b;border:1px solid rgba(199,255,69,.22);border-radius:5px}.single-pc-title{font:800 13px var(--display);color:#edf2f6}.single-pc-subtitle{margin-top:4px;color:#92a0ad;font-size:9px}.single-pc-status{display:inline-flex;align-items:center;gap:6px;margin-top:11px;padding:5px 8px;border-radius:3px;font-size:8px;font-weight:800}.single-pc-status.is-free{color:#c7ff45;background:rgba(199,255,69,.09)}.single-pc-status.is-busy{color:#f18a9c;background:rgba(241,138,156,.1)}.single-pc-specs{display:grid;gap:7px;margin-top:13px}.single-pc-spec{display:flex;justify-content:space-between;gap:10px;padding-bottom:6px;border-bottom:1px solid rgba(180,195,210,.09);font-size:8px}.single-pc-spec span{color:#83909c}.single-pc-spec strong{color:#dce4eb;text-align:right;font-weight:700}.cart-selected{display:block}@media(min-width:1500px){.reservation-workspace{grid-template-columns:260px minmax(520px,1fr) 315px;gap:16px;padding:17px}.arena-map{min-height:650px}.station-cluster{gap:12px 17px}.station-node{min-height:83px}.station-icon{width:36px;height:36px}.station-icon svg{width:33px;height:33px}}
@media(max-width:1120px){.reservation-workspace{grid-template-columns:220px minmax(400px,1fr) 260px;gap:9px;padding:9px}.portal-controls{padding:16px 13px;gap:17px}.reservation-cart{padding:16px 12px}.arena-panel{padding:11px 9px 7px}.station-cluster-core{grid-template-columns:repeat(8,minmax(29px,1fr))}.station-cluster-pro{grid-template-columns:repeat(6,minmax(29px,1fr))}.station-cluster-vip{grid-template-columns:repeat(4,minmax(29px,1fr))}.station-cluster{gap:6px 7px}.station-node{min-height:67px}}
@media(max-width:900px){.reservation-topbar{padding:0 14px}.reservation-topbar-center{display:none}.reservation-workspace{grid-template-columns:220px minmax(0,1fr)}.reservation-cart{grid-column:1/-1;min-height:auto}.cart-empty{min-height:115px}.cart-selected{display:block}.cart-footer{margin-top:0}}
@media(max-width:620px){.reservation-topbar{min-height:58px}.reservation-brand{min-width:0}.reservation-brand-mark{width:29px;height:29px}.reservation-user-links{gap:9px}.reservation-user-name{display:none}.reservation-workspace{display:flex;flex-direction:column;padding:8px;gap:8px}.portal-controls{display:grid;grid-template-columns:1fr 1fr;gap:13px;padding:14px}.portal-panel-heading{grid-column:1/-1}.club-selector{grid-column:1/-1;padding-bottom:10px}.portal-control-block{min-width:0}.portal-control-block:first-of-type{grid-column:1/-1}.portal-help{grid-column:1/-1;margin-top:0}.time-slots{gap:4px}.time-slot{height:28px;font-size:8px;padding:0 5px}.arena-panel{padding:12px 3px 5px}.arena-map{min-height:600px;padding:12px 8px;overflow-x:auto}.arena-map-topline{min-width:380px}.station-zone{min-width:380px}.station-cluster-core{grid-template-columns:repeat(8,40px);width:max-content}.station-cluster-pro{grid-template-columns:repeat(6,40px);width:max-content}.station-cluster-vip{grid-template-columns:repeat(4,40px);width:max-content}.station-cluster{gap:6px 7px}.station-node{min-height:66px}.arena-floor-label{min-width:380px}.arena-bottom{align-items:flex-start;flex-direction:column;gap:7px;padding-left:7px}.zone-legend,.status-legend{gap:9px;font-size:7px}.reservation-cart{min-height:auto;padding:15px}.cart-footer{margin-top:8px}}

.promo-entry{display:flex;gap:6px}
.promo-entry input{width:100%;min-width:0;height:36px;padding:0 9px;border:1px solid var(--portal-line);border-radius:4px;background:#13171c;color:#e9eef4;font:700 10px var(--display);text-transform:uppercase;outline:none}
.promo-entry input:focus{border-color:var(--portal-lime)}
.promo-entry button{flex:none;padding:0 10px;border:1px solid rgba(199,255,69,.35);border-radius:4px;background:rgba(199,255,69,.08);color:var(--portal-lime);font-size:9px;font-weight:800;cursor:pointer}
#promo-message{line-height:1.5}
#promo-message.is-valid{color:var(--portal-lime)}
#promo-message.is-invalid{color:#f18a9c}

</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('booking-form');
    if (!form) return;

    const stations = Array.from(form.querySelectorAll('[data-station]'));
    const computerInput = document.getElementById('computer_id');
    const hiddenStart = document.getElementById('starts_at');
    const dateInput = document.getElementById('booking_date');
    const durationInput = document.getElementById('duration_minutes');
    const promoInput = document.getElementById('promo-code');
    const promoApply = document.getElementById('promo-apply');
    const promoMessage = document.getElementById('promo-message');
    const timeButtons = Array.from(form.querySelectorAll('[data-time]'));
    const periodButtons = Array.from(form.querySelectorAll('[data-period-choice]'));
    const submit = document.getElementById('booking-submit');
    const message = document.getElementById('availability-message');
    const clubTimezone = @json(config('app.timezone'));

    let selectedComputerId = computerInput.value ? String(computerInput.value) : '';
    let selectedTime = hiddenStart.value.split('T')[1] || '00:00';
    let selectedHour = Number(selectedTime.slice(0, 2));
    let activePeriod = (selectedHour >= 19 || selectedHour < 6) ? 'night' : 'day';
    let timeAvailabilityReady = false;
    let checkingAvailability = false;
    let availabilityRequestId = 0;
    let timeRequestId = 0;
    const promoDefinitions = {
        START5: { type: 'percent', value: 5, label: 'Скидка 5%' },
        NIGHT10: { type: 'percent', value: 10, label: 'Скидка 10%' },
        EXTRA30: { type: 'bonus', value: 30, label: '+30 минут бесплатно' }
    };
    let appliedPromoCode = '';

    const byId = id => document.getElementById(id);
    const fmt = value => Number(value || 0).toLocaleString('ru-RU');
    const selectedStation = () => stations.find(station => station.dataset.id === selectedComputerId) || null;

    function clubNowKey() {
        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: clubTimezone, year: 'numeric', month: '2-digit', day: '2-digit',
            hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23'
        }).formatToParts(new Date());
        const data = Object.fromEntries(parts.filter(part => part.type !== 'literal').map(part => [part.type, part.value]));
        return data.year + '-' + data.month + '-' + data.day + 'T' + data.hour + ':' + data.minute + ':' + data.second;
    }

    function isPastSlot(time) {
        return !dateInput.value || (dateInput.value + 'T' + time + ':00') <= clubNowKey();
    }

    function currentPromo() {
        const code = (promoInput?.value || '').trim().toUpperCase();
        return code && promoDefinitions[code] ? promoDefinitions[code] : null;
    }

    function effectiveDuration() {
        const promo = appliedPromoCode ? promoDefinitions[appliedPromoCode] : null;
        return Number(durationInput.value || 30) + (promo && promo.type === 'bonus' ? promo.value : 0);
    }

    function applyPromo() {
        const code = (promoInput?.value || '').trim().toUpperCase();
        if (promoInput) promoInput.value = code;
        if (!code) {
            appliedPromoCode = '';
            if (promoMessage) {
                promoMessage.textContent = 'Введи промокод или оставь поле пустым.';
                promoMessage.className = 'control-hint';
            }
        } else if (!promoDefinitions[code]) {
            appliedPromoCode = '';
            if (promoMessage) {
                promoMessage.textContent = 'Промокод не найден. Проверь написание.';
                promoMessage.className = 'control-hint is-invalid';
            }
        } else {
            appliedPromoCode = code;
            const promo = promoDefinitions[code];
            if (promoMessage) {
                promoMessage.textContent = 'Применён: ' + promo.label;
                promoMessage.className = 'control-hint is-valid';
            }
        }
        renderTimeButtons();
        updateSelectedPanel();
        refreshTimeAvailability().then(ready => { if (ready) checkAvailability(); });
    }

    function durationLabel(minutes) {
        const hours = Math.floor(minutes / 60);
        const rest = minutes % 60;
        if (hours && rest) return hours + ' ч. ' + rest + ' мин.';
        if (hours) return hours + (hours === 1 ? ' час' : (hours < 5 ? ' часа' : ' часов'));
        return rest + ' мин.';
    }

    function endTime(time, durationMinutes) {
        const [hours, minutes] = time.split(':').map(Number);
        const end = new Date(2000, 0, 1, hours, minutes + durationMinutes);
        return end.toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });
    }

    function daytimeMinutes(date, time, durationMinutes) {
        if (!date || !time || durationMinutes <= 0) return 0;
        const [year, month, day] = date.split('-').map(Number);
        const [hour, minute] = time.split(':').map(Number);
        const start = Date.UTC(year, month - 1, day, hour, minute) / 60000;
        const end = start + durationMinutes;
        let total = 0;
        for (let dayStart = Math.floor(start / 1440) * 1440; dayStart < end; dayStart += 1440) {
            total += Math.max(0, Math.min(end, dayStart + 19 * 60) - Math.max(start, dayStart + 6 * 60));
        }
        return total;
    }

    function syncStart() {
        hiddenStart.value = dateInput.value && selectedTime ? dateInput.value + 'T' + selectedTime : '';
    }

    function renderTimeButtons() {
        let firstAvailable = '';
        timeButtons.forEach(button => {
            const visible = button.dataset.period === activePeriod;
            const past = isPastSlot(button.dataset.time);
            const available = button.dataset.available === '1';
            // Let visitors inspect a fully booked interval; busy stations remain disabled.
            const disabled = past || (selectedComputerId && !available) || !timeAvailabilityReady;
            button.hidden = !visible;
            button.disabled = disabled;
            button.classList.toggle('is-slot-full', timeAvailabilityReady && !available && !past);
            if (visible && !disabled && !firstAvailable) firstAvailable = button.dataset.time;
        });

        const currentStillAvailable = timeButtons.some(button =>
            button.dataset.time === selectedTime && button.dataset.period === activePeriod && !button.disabled
        );
        if (timeAvailabilityReady && !currentStillAvailable) {
            selectedTime = firstAvailable;
        }

        syncStart();
        timeButtons.forEach(button => button.classList.toggle(
            'is-active', button.dataset.time === selectedTime && button.dataset.period === activePeriod && !button.disabled
        ));
        byId('time-hint').textContent = selectedTime
            ? 'Начало сеанса: ' + selectedTime + (selectedComputerId ? ' · проверено для выбранного ПК' : ' · свободно компьютеров отмечено справа')
            : 'На эту дату и длительность свободных интервалов нет';
    }

    function updateSelectedPanel() {
        const station = selectedStation();
        const chosen = !!station;
        const available = chosen && station.dataset.available === '1' && !station.disabled;
        const requestedDuration = Number(durationInput.value || 30);
        const duration = effectiveDuration();
        const rate = chosen ? Number(station.dataset.price || 0) : 0;
        const baseTotal = rate * requestedDuration / 60;
        const dayDiscount = Math.round(rate * daytimeMinutes(dateInput.value, selectedTime, requestedDuration) / 60 * 0.20 * 100) / 100;
        const promo = appliedPromoCode ? promoDefinitions[appliedPromoCode] : null;
        const promoDiscount = promo && promo.type === 'percent' ? Math.round((baseTotal - dayDiscount) * promo.value / 100 * 100) / 100 : 0;
        const total = Math.max(0, baseTotal - dayDiscount - promoDiscount);

        computerInput.value = chosen ? station.dataset.id : '';
        byId('cart-count').textContent = chosen ? '1' : '0';
        byId('cart-empty').hidden = chosen;
        byId('cart-selected').hidden = !chosen;

        stations.forEach(item => {
            const selected = chosen && item.dataset.id === selectedComputerId;
            item.classList.toggle('is-selected', selected);
            item.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });

        if (chosen) {
            byId('selected-pc-title').textContent = 'PC-' + station.dataset.number + ' · ' + station.dataset.name;
            byId('selected-pc-subtitle').textContent = station.dataset.class + ' · ' + station.dataset.zone;
            const state = byId('selected-pc-status');
            state.className = 'single-pc-status ' + (available ? 'is-free' : 'is-busy');
            state.textContent = available ? '● СВОБОДЕН НА ВЫБРАННОЕ ВРЕМЯ' : '● ЗАНЯТ НА ВЫБРАННОЕ ВРЕМЯ';

            const specs = [
                ['Процессор', station.dataset.cpu],
                ['Видеокарта', station.dataset.gpu],
                ['ОЗУ', station.dataset.ram],
                ['Монитор', station.dataset.monitor],
            ];
            byId('selected-pc-specs').innerHTML = '';
            specs.forEach(([label, value]) => {
                if (!value) return;
                const row = document.createElement('div');
                row.className = 'single-pc-spec';
                const left = document.createElement('span'); left.textContent = label;
                const right = document.createElement('strong'); right.textContent = value;
                row.append(left, right);
                byId('selected-pc-specs').appendChild(row);
            });
        }

        byId('cart-date').textContent = dateInput.value
            ? new Date(dateInput.value + 'T12:00:00').toLocaleDateString('ru-RU', { day: '2-digit', month: 'long', year: 'numeric' })
            : 'Дата не выбрана';
        byId('cart-time').textContent = selectedTime ? selectedTime + ' — ' + endTime(selectedTime, duration) : 'Время не выбрано';
        byId('cart-duration').textContent = durationLabel(duration) + (duration > requestedDuration ? ' (с бонусом)' : '');
        byId('cart-rate').textContent = chosen ? fmt(rate) + ' ₽' : '— ₽';
        byId('price-total').innerHTML = chosen ? fmt(total) + ' <small>₽</small>' : '— <small>₽</small>';
        const priceNotes = [];
        if (dayDiscount > 0) priceNotes.push('дневная скидка −20%');
        if (promo && promo.type === 'percent') priceNotes.push('промокод −' + promo.value + '%');
        if (promo && promo.type === 'bonus') priceNotes.push('+30 мин бесплатно');
        byId('price-details').textContent = chosen
            ? fmt(rate) + ' ₽/час × ' + durationLabel(requestedDuration) + (priceNotes.length ? ' · ' + priceNotes.join(' · ') : '')
            : 'Выбери один компьютер, чтобы увидеть стоимость';
        byId('promo-summary-row').hidden = !promo && dayDiscount <= 0;
        byId('promo-summary-label').textContent = promo && dayDiscount > 0 ? 'Скидки' : (dayDiscount > 0 ? 'Дневная скидка 20%' : (promo?.label || 'Промокод'));
        byId('promo-summary-value').textContent = [
            dayDiscount > 0 ? 'день −' + fmt(dayDiscount) + ' ₽' : '',
            promo && promo.type === 'percent' ? 'код −' + fmt(promoDiscount) + ' ₽' : '',
            promo && promo.type === 'bonus' ? '+30 мин.' : '',
        ].filter(Boolean).join(' · ');
        submit.disabled = checkingAvailability || !chosen || !available || !hiddenStart.value || !timeAvailabilityReady;
    }

    async function refreshTimeAvailability() {
        if (!dateInput.value || !durationInput.value) return false;
        const requestId = ++timeRequestId;
        // Invalidate any map response that was requested for the previous date/time.
        ++availabilityRequestId;
        timeAvailabilityReady = false;
        checkingAvailability = true;
        byId('availability-free').textContent = '—';
        byId('availability-busy').textContent = '—';
        byId('availability-unavailable').textContent = '—';
        byId('availability-updated').textContent = 'Проверяем…';
        message.textContent = 'Обновляем занятость компьютеров для выбранных даты и времени…';
        stations.forEach(station => {
            station.disabled = true;
            station.dataset.available = '0';
            station.classList.remove('is-free', 'is-busy', 'is-service');
            station.classList.add('is-unavailable');
            station.querySelector('.station-state').textContent = 'ПРОВЕРКА';
        });
        renderTimeButtons();
        updateSelectedPanel();

        try {
            const url = new URL(form.dataset.timeSlotsUrl, window.location.origin);
            url.searchParams.set('date', dateInput.value);
            url.searchParams.set('duration_minutes', String(effectiveDuration()));
            if (selectedComputerId) url.searchParams.set('computer_id', selectedComputerId);

            const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'Не удалось проверить свободное время.');
            if (requestId !== timeRequestId) return false;

            const slots = new Map((payload.slots || []).map(slot => [slot.time, slot]));
            const requestedTime = selectedTime;
            const selectedWasUnavailable = !!selectedComputerId && !(slots.get(requestedTime)?.available);
            if (selectedWasUnavailable) {
                selectedComputerId = '';
                computerInput.value = '';
                message.textContent = 'Выбранный компьютер заняли или он стал недоступен. Выбери другое место; выбранное время сохранено.';
            }

            timeButtons.forEach(button => {
                const slot = slots.get(button.dataset.time);
                const available = !!slot && (selectedWasUnavailable ? Number(slot.available_count || 0) > 0 : !!slot.available);
                button.dataset.available = available ? '1' : '0';
                const count = button.querySelector('.time-slot-count');
                if (count) count.textContent = selectedComputerId ? (available ? 'OK' : '—') : String(slot?.available_count ?? 0);
                button.title = selectedComputerId
                    ? (available ? 'Этот компьютер свободен на весь интервал' : 'Этот компьютер занят в выбранное время')
                    : 'Свободно компьютеров: ' + (slot?.available_count ?? 0);
            });

            timeAvailabilityReady = true;
            renderTimeButtons();
            updateSelectedPanel();
            return true;
        } catch (error) {
            if (requestId !== timeRequestId) return false;
            timeAvailabilityReady = false;
            checkingAvailability = false;
            renderTimeButtons();
            updateSelectedPanel();
            byId('availability-updated').textContent = 'Проверка не выполнена';
            message.textContent = error.message;
            return false;
        }
    }

    async function checkAvailability() {
        syncStart();
        if (!hiddenStart.value || !durationInput.value) {
            message.textContent = 'Выбери дату, время и продолжительность.';
            updateSelectedPanel();
            return;
        }

        const requestId = ++availabilityRequestId;
        checkingAvailability = true;
        updateSelectedPanel();

        try {
            const url = new URL(form.dataset.availabilityUrl, window.location.origin);
            url.searchParams.set('starts_at', hiddenStart.value);
            url.searchParams.set('duration_minutes', String(effectiveDuration()));
            const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'Не удалось обновить карту.');
            if (requestId !== availabilityRequestId) return;

            let free = 0;
            let busy = 0;
            let unavailable = 0;
            payload.computers.forEach(item => {
                const station = stations.find(node => node.dataset.id === String(item.id));
                if (!station) return;
                const available = !!item.available;
                const isBusy = !!item.busy;
                station.dataset.available = available ? '1' : '0';
                station.disabled = !available;
                station.classList.remove('is-free', 'is-busy', 'is-service', 'is-unavailable');

                if (available) {
                    station.classList.add('is-free');
                    station.querySelector('.station-state').textContent = 'СВОБОДЕН';
                    free++;
                } else if (isBusy) {
                    station.classList.add('is-busy');
                    station.querySelector('.station-state').textContent = 'ЗАНЯТ';
                    busy++;
                } else if (item.status === 'maintenance') {
                    station.classList.add('is-service');
                    station.querySelector('.station-state').textContent = 'СЕРВИС';
                    unavailable++;
                } else {
                    station.classList.add('is-unavailable');
                    station.querySelector('.station-state').textContent = 'НЕДОСТУПЕН';
                    unavailable++;
                }
            });

            checkingAvailability = false;
            const selected = selectedStation();
            let selectionWasCleared = false;
            if (selected && selected.dataset.available !== '1') {
                const selectedNumber = selected.dataset.number;
                selectedComputerId = '';
                computerInput.value = '';
                selectionWasCleared = true;
                message.textContent = 'PC-' + selectedNumber + ' больше недоступен на выбранное время. Выбери другое место.';
            } else {
                message.textContent = 'Свободно ' + free + ' из ' + stations.length + ' компьютеров на выбранное время. Занято: ' + busy + '.';
            }
            byId('availability-free').textContent = String(free);
            byId('availability-busy').textContent = String(busy);
            byId('availability-unavailable').textContent = String(unavailable);
            byId('availability-updated').textContent = 'Обновлено: ' + new Date().toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            updateSelectedPanel();
            if (selectionWasCleared) refreshTimeAvailability();
        } catch (error) {
            if (requestId !== availabilityRequestId) return;
            checkingAvailability = false;
            selectedComputerId = '';
            computerInput.value = '';
            stations.forEach(station => {
                station.dataset.available = '0';
                station.disabled = true;
                station.classList.remove('is-free', 'is-busy', 'is-service');
                station.classList.add('is-unavailable');
                station.querySelector('.station-state').textContent = 'НЕТ СВЯЗИ';
            });
            timeAvailabilityReady = false;
            byId('availability-free').textContent = '—';
            byId('availability-busy').textContent = '—';
            byId('availability-unavailable').textContent = '—';
            byId('availability-updated').textContent = 'Проверка не выполнена';
            renderTimeButtons();
            updateSelectedPanel();
            message.textContent = 'Не удалось проверить расписание. Бронирование временно недоступно — обнови страницу или попробуй позже.';
        }
    }

    stations.forEach(station => {
        station.addEventListener('click', async function () {
            if (station.disabled) return;
            selectedComputerId = selectedComputerId === station.dataset.id ? '' : station.dataset.id;
            computerInput.value = selectedComputerId;
            updateSelectedPanel();
            if (await refreshTimeAvailability()) await checkAvailability();
        });
    });

    timeButtons.forEach(button => button.addEventListener('click', async function () {
        if (button.disabled) return;
        selectedTime = button.dataset.time;
        syncStart();
        renderTimeButtons();
        updateSelectedPanel();
        await checkAvailability();
    }));

    periodButtons.forEach(button => button.addEventListener('click', async function () {
        activePeriod = button.dataset.periodChoice;
        periodButtons.forEach(item => item.classList.toggle('is-active', item === button));
        renderTimeButtons();
        updateSelectedPanel();
        await checkAvailability();
    }));

    dateInput.addEventListener('change', async function () {
        if (await refreshTimeAvailability()) await checkAvailability();
    });

    durationInput.addEventListener('change', async function () {
        if (await refreshTimeAvailability()) await checkAvailability();
    });
    promoApply?.addEventListener('click', applyPromo);
    promoInput?.addEventListener('change', applyPromo);
    promoInput?.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            applyPromo();
        }
    });

    form.addEventListener('submit', function (event) {
        const station = selectedStation();
        if (!station || station.dataset.available !== '1' || !hiddenStart.value) {
            event.preventDefault();
            message.textContent = 'Сначала выбери свободный компьютер, дату и доступное время.';
        }
    });

    // Restore a single preselected PC only; never restore a list of computer IDs.
    if (selectedComputerId && !selectedStation()) {
        selectedComputerId = '';
        computerInput.value = '';
    }
    periodButtons.forEach(button => button.classList.toggle('is-active', button.dataset.periodChoice === activePeriod));
    if (promoInput && promoInput.value.trim()) {
        const initialCode = promoInput.value.trim().toUpperCase();
        if (promoDefinitions[initialCode]) {
            appliedPromoCode = initialCode;
            promoMessage.textContent = 'Применён: ' + promoDefinitions[initialCode].label;
            promoMessage.className = 'control-hint is-valid';
        }
    }
    refreshTimeAvailability().then(ready => { if (ready) checkAvailability(); });

    // Re-check the map while the booking portal remains open. Hidden tabs are
    // skipped so polling does not run unnecessarily in the background.
    window.setInterval(function () {
        if (document.visibilityState !== 'visible') return;
        refreshTimeAvailability().then(ready => { if (ready) checkAvailability(); });
    }, 30000);
});
</script>
@endpush
