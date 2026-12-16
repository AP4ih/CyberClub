@extends('layouts.app')
@section('title', 'Подтверждение бронирования')

@section('content')
@php
    $statusLabels = [
        'confirmed' => 'Подтверждено',
        'in_progress' => 'Сеанс идёт',
        'completed' => 'Завершено',
        'cancelled' => 'Отменено',
    ];
@endphp
<section class="ticket-page">
    <div class="ticket-card">
        <div class="ticket-header">
            <a class="ticket-brand" href="{{ route('home') }}">CYBER<span>CLUB</span></a>
            <span class="ticket-status">{{ $statusLabels[$booking->status] ?? $booking->status }}</span>
        </div>
        <div class="ticket-heading">
            <div class="section-kicker">BOOKING CONFIRMATION</div>
            <h1>ПОДТВЕРЖДЕНИЕ <span>БРОНИ</span></h1>
            <p>Сохраните это подтверждение или распечатайте его перед посещением клуба.</p>
        </div>
        <div class="ticket-code">
            <span>НОМЕР БРОНИРОВАНИЯ</span>
            <strong>#{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div class="ticket-grid">
            <div><span>КЛИЕНТ</span><strong>{{ $booking->user->name }}</strong></div>
            <div><span>ЭЛЕКТРОННАЯ ПОЧТА</span><strong>{{ $booking->user->email }}</strong></div>
            <div><span>ИГРОВОЕ МЕСТО</span><strong>{{ $booking->computer?->name ?? 'Компьютер не найден' }} · PC-{{ str_pad((string) ($booking->computer?->number ?? 0), 2, '0', STR_PAD_LEFT) }}</strong></div>
            <div><span>КЛАСС ОБОРУДОВАНИЯ</span><strong>{{ $booking->tariff?->name ?? 'Не указан' }}</strong></div>
            <div><span>ДАТА</span><strong>{{ $booking->starts_at->format('d.m.Y') }}</strong></div>
            <div><span>ВРЕМЯ</span><strong>{{ $booking->starts_at->format('H:i') }} — {{ ($booking->actual_ends_at ?? $booking->ends_at)->format('d.m.Y H:i') }}</strong></div>
            <div><span>ПРОДОЛЖИТЕЛЬНОСТЬ</span><strong>{{ intdiv((int) ($booking->duration_minutes ?: $booking->duration_hours * 60), 60) }} ч. {{ ((int) ($booking->duration_minutes ?: $booking->duration_hours * 60)) % 60 }} мин.</strong></div>
            <div><span>СТОИМОСТЬ ЧАСА</span><strong>{{ number_format((float) ($booking->hourly_rate ?? $booking->tariff?->price_per_hour ?? 0), 2, ',', ' ') }} ₽</strong></div>
            @if((float) $booking->day_discount_amount > 0)
                <div><span>ДНЕВНАЯ СКИДКА 20%</span><strong>−{{ number_format((float) $booking->day_discount_amount, 2, ',', ' ') }} ₽</strong></div>
            @endif
            @if($booking->promo_code)
                <div><span>ПРОМОКОД</span><strong>{{ $booking->promo_code }}@if((float) $booking->discount_amount > 0) · скидка {{ number_format((float) $booking->discount_amount, 2, ',', ' ') }} ₽@elseif((int) $booking->bonus_minutes > 0) · +{{ $booking->bonus_minutes }} мин.@endif</strong></div>
            @endif
        </div>
        <div class="ticket-total">
            <span>ИТОГОВАЯ СТОИМОСТЬ БРОНИРОВАНИЯ</span>
            <strong>{{ number_format((float) $booking->total_price, 2, ',', ' ') }} ₽</strong>
        </div>
        <p class="ticket-note">Это подтверждение бронирования учебной системы CyberClub, а не кассовый или платёжный чек. Реальное списание денежных средств не выполняется.</p>
        <div class="ticket-actions">
            <button type="button" class="btn btn-primary" onclick="window.print()">Распечатать / сохранить PDF</button>
            <a href="{{ route('account') }}" class="btn btn-ghost">Вернуться в личный кабинет</a>
        </div>
    </div>
</section>
@endsection

@push('styles')
<style>
.ticket-page{padding:42px 18px 70px}
.ticket-card{max-width:760px;margin:0 auto;padding:34px;border:1px solid rgba(155,174,204,.18);border-radius:12px;background:linear-gradient(145deg,#151d2b,#0c121d);box-shadow:0 20px 70px rgba(0,0,0,.25)}
.ticket-header{display:flex;justify-content:space-between;align-items:center;padding-bottom:20px;border-bottom:1px solid rgba(155,174,204,.15)}
.ticket-brand{font:800 20px var(--display);letter-spacing:1px;color:#fff;text-decoration:none}
.ticket-brand span{color:#c7ff45}
.ticket-status{padding:6px 10px;border:1px solid rgba(199,255,69,.24);border-radius:5px;color:#c7ff45;background:rgba(199,255,69,.08);font-size:9px;font-weight:800}
.ticket-heading{padding:27px 0 20px}
.ticket-heading h1{margin:9px 0;font:800 clamp(23px,4vw,34px) var(--display);color:#f2f5fa}
.ticket-heading h1 span{color:#c7ff45}
.ticket-heading p{margin:0;color:#92a0b3;font-size:11px}
.ticket-code{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:4px 0 22px;padding:14px 16px;border:1px dashed rgba(199,255,69,.3);border-radius:7px;background:rgba(199,255,69,.045)}
.ticket-code span,.ticket-grid span,.ticket-total span{display:block;color:#8290a6;font:700 8px var(--display);letter-spacing:.7px}
.ticket-code strong{color:#c7ff45;font:800 20px var(--display)}
.ticket-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 20px}
.ticket-grid>div{padding:13px 0;border-bottom:1px solid rgba(155,174,204,.12)}
.ticket-grid strong{display:block;margin-top:6px;color:#e7edf5;font-size:11px;overflow-wrap:anywhere}
.ticket-total{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:18px;padding:17px;border-radius:7px;background:rgba(199,255,69,.07)}
.ticket-total strong{color:#c7ff45;font:800 24px var(--display);white-space:nowrap}
.ticket-note{margin:16px 0 0;color:#78869a;font-size:9px;line-height:1.6}
.ticket-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:22px}
.ticket-actions .btn{padding:11px 15px;font-size:10px}
@media(max-width:560px){.ticket-page{padding:20px 10px 40px}.ticket-card{padding:20px 15px}.ticket-grid{grid-template-columns:1fr}.ticket-total{align-items:flex-start;flex-direction:column}.ticket-actions{display:grid}}
@media print{
    body{background:#fff!important;color:#111!important}
    .site-header,.site-footer,.ambient,.ticket-actions{display:none!important}
    .ticket-page{padding:0!important}
    .ticket-card{max-width:none;margin:0;padding:18mm;border:1px solid #ccc;border-radius:0;background:#fff!important;box-shadow:none}
    .ticket-brand,.ticket-heading h1,.ticket-grid strong{color:#111!important}
    .ticket-brand span,.ticket-heading h1 span,.ticket-code strong,.ticket-total strong{color:#222!important}
    .ticket-status,.ticket-code,.ticket-total{background:#f6f6f6!important;color:#111!important}
    .ticket-note,.ticket-grid span,.ticket-code span,.ticket-total span{color:#555!important}
    .ticket-grid>div{border-color:#ddd!important}
}
</style>
@endpush
