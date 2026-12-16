@extends('layouts.app')
@section('title', 'Статистика клуба')

@section('content')
<section class="page-hero admin-hero admin-page-hero">
    <div class="container">
        <div class="section-kicker">CONTROL ROOM / ANALYTICS</div>
        <h1>СТАТИСТИКА <span>КЛУБА</span></h1>
        <p>Бронирования, загрузка игрового зала, популярность компьютеров и расчётная стоимость заказов.</p>
    </div>
</section>

<section class="section admin-page statistics-page">
    <div class="container">
        <nav class="admin-quick-nav" aria-label="Разделы панели администратора">
            <a class="admin-quick-link" href="{{ route('admin.dashboard') }}">Обзор</a>
            <a class="admin-quick-link" href="{{ route('admin.bookings') }}">Бронирования</a>
            <a class="admin-quick-link is-active" href="{{ route('admin.statistics') }}">Статистика</a>
            <a class="admin-quick-link" href="{{ route('notifications.index') }}">Уведомления</a>
        </nav>

        <section class="statistics-filter-card">
            <div class="statistics-section-heading">
                <div><span class="section-kicker">REPORT FILTERS</span><h2>ПАРАМЕТРЫ <span>ОТЧЁТА</span></h2></div>
                <span class="statistics-period-label">{{ $data['periodLabel'] }}</span>
            </div>
            <form method="GET" action="{{ route('admin.statistics') }}" class="statistics-filter-grid">
                <label>Период
                    <select name="period" id="statistics-period">
                        <option value="today" @selected($filters['period'] === 'today')>Сегодня</option>
                        <option value="last7" @selected($filters['period'] === 'last7')>Последние 7 дней</option>
                        <option value="this_month" @selected($filters['period'] === 'this_month')>Текущий месяц</option>
                        <option value="previous_month" @selected($filters['period'] === 'previous_month')>Предыдущий месяц</option>
                        <option value="custom" @selected($filters['period'] === 'custom')>Произвольный период</option>
                    </select>
                </label>
                <label>Дата с
                    <input type="date" name="from" value="{{ $filters['from'] }}" id="statistics-from" {{ $filters['period'] === 'custom' ? 'required' : '' }}>
                </label>
                <label>Дата по
                    <input type="date" name="to" value="{{ $filters['to'] }}" id="statistics-to" {{ $filters['period'] === 'custom' ? 'required' : '' }}>
                </label>
                <label>Зона зала
                    <select name="zone"><option value="">Все зоны</option>@foreach($zones as $zone)<option value="{{ $zone }}" @selected($filters['zone'] === $zone)>{{ $zone }}</option>@endforeach</select>
                </label>
                <label>Класс оборудования
                    <select name="tariff_id"><option value="">Все классы</option>@foreach($tariffs as $tariff)<option value="{{ $tariff->id }}" @selected((string) $filters['tariff_id'] === (string) $tariff->id)>{{ $tariff->name }}</option>@endforeach</select>
                </label>
                <label>Статус брони
                    <select name="status">
                        <option value="">Все статусы</option>
                        <option value="confirmed" @selected($filters['status'] === 'confirmed')>Подтверждена</option>
                        <option value="in_progress" @selected($filters['status'] === 'in_progress')>В процессе</option>
                        <option value="completed" @selected($filters['status'] === 'completed')>Завершена</option>
                        <option value="cancelled" @selected($filters['status'] === 'cancelled')>Отменена</option>
                    </select>
                </label>
                <label>Группировка графиков
                    <select name="group_by">
                        <option value="auto" @selected($filters['group_by'] === 'auto')>Автоматически</option>
                        <option value="hour" @selected($filters['group_by'] === 'hour')>По часам</option>
                        <option value="day" @selected($filters['group_by'] === 'day')>По дням</option>
                        <option value="month" @selected($filters['group_by'] === 'month')>По месяцам</option>
                    </select>
                </label>
                <div class="statistics-filter-actions">
                    <button class="btn btn-primary" type="submit">Применить фильтры</button>
                    <a class="admin-section-action" href="{{ route('admin.statistics') }}">Сбросить</a>
                    <a class="statistics-export-button" href="{{ route('admin.statistics.export', request()->query()) }}">Экспорт CSV ↓</a>
                </div>
            </form>
        </section>

        <section class="statistics-section">
            <div class="statistics-section-heading"><div><span class="section-kicker">01 / KEY METRICS</span><h2>ОСНОВНЫЕ <span>ПОКАЗАТЕЛИ</span></h2></div></div>
            <div class="statistics-kpi-grid">
                <article class="statistics-kpi"><span>ВСЕГО БРОНИРОВАНИЙ</span><strong>{{ number_format($data['metrics']['totalBookings'], 0, ',', ' ') }}</strong><small>Дата начала входит в выбранный период</small></article>
                <article class="statistics-kpi"><span>УНИКАЛЬНЫЕ КЛИЕНТЫ</span><strong>{{ number_format($data['metrics']['uniqueClients'], 0, ',', ' ') }}</strong><small>Пользователи с бронями в периоде</small></article>
                <article class="statistics-kpi statistics-kpi-accent"><span>РАСЧЁТНАЯ СТОИМОСТЬ</span><strong>{{ number_format($data['metrics']['revenue'], 0, ',', ' ') }} ₽</strong><small>Без отменённых броней; это не фактическая оплата</small></article>
                <article class="statistics-kpi"><span>СРЕДНЯЯ СТОИМОСТЬ</span><strong>{{ number_format($data['metrics']['averagePrice'], 0, ',', ' ') }} ₽</strong><small>На одну учитываемую бронь</small></article>
                <article class="statistics-kpi"><span>СРЕДНЯЯ ДЛИТЕЛЬНОСТЬ</span><strong>{{ number_format($data['metrics']['averageDurationMinutes'] / 60, 1, ',', ' ') }} ч.</strong><small>По неотменённым бронированиям</small></article>
                <article class="statistics-kpi"><span>ЗАВЕРШЁННЫЕ</span><strong>{{ number_format($data['metrics']['statuses']['completed'], 0, ',', ' ') }}</strong><small>Завершённые посещения за период</small></article>
            </div>
        </section>

        <section class="statistics-section">
            <div class="statistics-section-heading"><div><span class="section-kicker">02 / COMPUTER ROOM</span><h2>ЗАГРУЗКА <span>ЗАЛА</span></h2></div></div>
            <div class="statistics-occupancy-layout">
                <article class="statistics-occupancy-card">
                    <div class="statistics-occupancy-number">{{ number_format($data['metrics']['occupancyPercent'], 1, ',', ' ') }}<small>%</small></div>
                    <div class="statistics-occupancy-track"><span style="width: {{ min(100, max(0, $data['metrics']['occupancyPercent'])) }}%"></span></div>
                    <p>Плановая загрузка компьютерного фонда за {{ $data['periodLabel'] }}.</p>
                </article>
                <div class="statistics-current-grid">
                    <article><span>Активные ПК</span><strong>{{ $data['metrics']['activeComputers'] }}</strong></article>
                    <article><span>Свободны сейчас</span><strong>{{ $data['metrics']['freeComputers'] }}</strong></article>
                    <article><span>Заняты сейчас</span><strong>{{ $data['metrics']['busyComputers'] }}</strong></article>
                    <article><span>Забронировано, компьютер-часов</span><strong>{{ number_format($data['metrics']['bookedComputerHours'], 1, ',', ' ') }}</strong></article>
                    <article><span>Доступно, компьютер-часов (оценка)</span><strong>{{ number_format($data['metrics']['capacityComputerHours'], 1, ',', ' ') }}</strong></article>
                </div>
            </div>
            <p class="statistics-method-note">Методика: забронированные компьютер-часы / доступные компьютер-часы × 100%. Учитываются подтверждённые, выполняемые и завершённые брони; отменённые исключены. Будущие подтверждённые брони входят в плановую загрузку. Вместимость рассчитывается по текущему числу активных ПК и не учитывает историю изменения состояния оборудования.</p>
        </section>

        <section class="statistics-section">
            <div class="statistics-section-heading"><div><span class="section-kicker">03 / BOOKINGS TREND</span><h2>ДИНАМИКА <span>БРОНИРОВАНИЙ</span></h2><p>Группировка: {{ ['hour' => 'по часам', 'day' => 'по дням', 'month' => 'по месяцам'][$data['groupBy']] ?? 'автоматически' }}</p></div></div>
            @if($data['metrics']['totalBookings'] > 0)
                <div class="statistics-chart-list">
                    @foreach($data['series'] as $item)
                        <div class="statistics-chart-row"><span class="statistics-chart-label">{{ $item['label'] }}</span><div class="statistics-chart-track"><i style="width: {{ $item['percent'] }}%"></i></div><strong>{{ $item['count'] }}</strong></div>
                    @endforeach
                </div>
            @else
                <div class="statistics-empty">За выбранный период бронирований нет.</div>
            @endif
        </section>

        <section class="statistics-two-columns">
            <article class="statistics-section statistics-panel">
                <div class="statistics-section-heading"><div><span class="section-kicker">04 / PEAK HOURS</span><h2>ПОПУЛЯРНЫЕ <span>ЧАСЫ</span></h2></div></div>
                <div class="statistics-hour-grid">
                    @foreach($data['hourly'] as $item)
                        @php $maxHour = max(1, ...array_column($data['hourly'], 'count')); $hourPercent = (int) round($item['count'] / $maxHour * 100); @endphp
                        <div class="statistics-hour-item" title="{{ $item['label'] }} — {{ $item['count'] }} броней"><span>{{ $item['label'] }}</span><i><b style="height: {{ $hourPercent }}%"></b></i><strong>{{ $item['count'] }}</strong></div>
                    @endforeach
                </div>
                <p class="statistics-method-note">Показывается час начала бронирования. Отменённые брони не учитываются.</p>
            </article>
            <article class="statistics-section statistics-panel">
                <div class="statistics-section-heading"><div><span class="section-kicker">05 / BOOKING STATUS</span><h2>СТАТУСЫ <span>ЗАЯВОК</span></h2></div></div>
                <div class="statistics-status-list">
                    @php $statusColors = ['confirmed' => 'green', 'in_progress' => 'blue', 'completed' => 'violet', 'cancelled' => 'red']; @endphp
                    @foreach($data['statusLabels'] as $status => $label)
                        @php $count = $data['metrics']['statuses'][$status] ?? 0; $percent = $data['metrics']['totalBookings'] > 0 ? $count / $data['metrics']['totalBookings'] * 100 : 0; @endphp
                        <div class="statistics-status-row"><span>{{ $label }}</span><div><i class="status-{{ $statusColors[$status] }}" style="width: {{ $percent }}%"></i></div><strong>{{ $count }}</strong></div>
                    @endforeach
                </div>
            </article>
        </section>

        <section class="statistics-two-columns">
            <article class="statistics-section statistics-panel">
                <div class="statistics-section-heading"><div><span class="section-kicker">06 / TOP STATIONS</span><h2>ПОПУЛЯРНЫЕ <span>КОМПЬЮТЕРЫ</span></h2><p>Рейтинг по количеству неотменённых бронирований.</p></div></div>
                @if($data['topComputers']->isNotEmpty())
                    <div class="statistics-ranking-list">
                        @foreach($data['topComputers'] as $index => $item)
                            <div><span class="statistics-rank">{{ $index + 1 }}</span><strong>{{ $item->label }}</strong><span>{{ $item->booking_count }} брон.</span><small>{{ number_format($item->booked_minutes / 60, 1, ',', ' ') }} ч.</small></div>
                        @endforeach
                    </div>
                @else
                    <div class="statistics-empty">Нет данных по компьютерам за выбранный период.</div>
                @endif
            </article>
            <article class="statistics-section statistics-panel">
                <div class="statistics-section-heading"><div><span class="section-kicker">07 / ZONE DEMAND</span><h2>СПРОС ПО <span>ЗОНАМ</span></h2></div></div>
                @if($data['zones']->isNotEmpty())
                    @php $maxZone = max(1, (int) $data['zones']->max('booking_count')); @endphp
                    <div class="statistics-zone-list">
                        @foreach($data['zones'] as $item)
                            <div><span>{{ $item->label }}</span><i><b style="width: {{ (int) round($item->booking_count / $maxZone * 100) }}%"></b></i><strong>{{ $item->booking_count }}</strong></div>
                        @endforeach
                    </div>
                @else
                    <div class="statistics-empty">Нет данных по зонам за выбранный период.</div>
                @endif
            </article>
        </section>

        <section class="statistics-section">
            <div class="statistics-section-heading"><div><span class="section-kicker">08 / REVENUE TREND</span><h2>РАСЧЁТНАЯ СТОИМОСТЬ <span>ПО ПЕРИОДАМ</span></h2></div></div>
            @if($data['metrics']['revenue'] > 0)
                <div class="statistics-chart-list">
                    @foreach($data['series'] as $item)
                        <div class="statistics-chart-row"><span class="statistics-chart-label">{{ $item['label'] }}</span><div class="statistics-chart-track is-revenue"><i style="width: {{ $item['revenuePercent'] }}%"></i></div><strong>{{ number_format($item['revenue'], 0, ',', ' ') }} ₽</strong></div>
                    @endforeach
                </div>
            @else
                <div class="statistics-empty">Нет расчётной стоимости за выбранный период.</div>
            @endif
            <p class="statistics-method-note">В сумму входят бронирования со статусами «Подтверждено», «В процессе» и «Завершено». Отменённые заявки исключены. Это расчётная стоимость заказов, а не фактические поступления денежных средств.</p>
        </section>
    </div>
</section>
@endsection

@push('styles')
<style>
.statistics-page{padding-top:22px}.statistics-filter-card,.statistics-section{padding:21px;margin-bottom:18px;border:1px solid rgba(180,195,210,.13);border-radius:10px;background:rgba(17,22,28,.86)}
.statistics-section-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;margin-bottom:17px}.statistics-section-heading h2{margin:5px 0 0;color:#f0f3f6;font:800 21px var(--display);letter-spacing:-.4px}.statistics-section-heading h2 span{color:var(--lime)}.statistics-section-heading p{margin:6px 0 0;color:#86929e;font-size:11px}.statistics-period-label{padding:7px 10px;border:1px solid rgba(199,255,69,.22);border-radius:5px;color:var(--lime);font-size:11px}
.statistics-filter-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.statistics-filter-grid label{display:grid;gap:6px;color:#aab5bf;font-size:10px;font-weight:800}.statistics-filter-grid input,.statistics-filter-grid select{width:100%;height:39px;padding:0 10px;border:1px solid rgba(180,195,210,.17);border-radius:5px;background:#11171d;color:#e5ebf1;font:500 11px var(--font);min-width:0}.statistics-filter-actions{grid-column:1/-1;display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:3px}.statistics-export-button{color:var(--lime);font-size:11px;font-weight:800;text-decoration:none}
.statistics-kpi-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:11px}.statistics-kpi{padding:16px;border:1px solid rgba(180,195,210,.12);border-radius:8px;background:#141a20}.statistics-kpi>span{display:block;color:#87939f;font:800 9px var(--display);letter-spacing:.6px}.statistics-kpi strong{display:block;margin:10px 0 5px;color:#f0f3f6;font:800 25px var(--display)}.statistics-kpi small{display:block;color:#7e8995;font-size:10px;line-height:1.45}.statistics-kpi-accent{border-color:rgba(199,255,69,.3)}.statistics-kpi-accent strong{color:var(--lime)}
.statistics-occupancy-layout{display:grid;grid-template-columns:minmax(210px,.8fr) 1.6fr;gap:16px}.statistics-occupancy-card{padding:19px;border-radius:8px;background:linear-gradient(145deg,rgba(199,255,69,.1),rgba(17,22,28,.85));border:1px solid rgba(199,255,69,.18)}.statistics-occupancy-number{color:var(--lime);font:800 42px var(--display)}.statistics-occupancy-number small{font-size:18px}.statistics-occupancy-track,.statistics-chart-track,.statistics-status-row>div,.statistics-zone-list i{height:8px;border-radius:10px;background:rgba(180,195,210,.12);overflow:hidden}.statistics-occupancy-track span{display:block;height:100%;border-radius:10px;background:var(--lime)}.statistics-occupancy-card p{color:#9ba6b1;font-size:10px;line-height:1.5}.statistics-current-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.statistics-current-grid article{padding:12px;border:1px solid rgba(180,195,210,.12);border-radius:7px;background:#141a20}.statistics-current-grid span{display:block;color:#88949f;font-size:10px}.statistics-current-grid strong{display:block;margin-top:5px;color:#ecf0f4;font:800 18px var(--display)}.statistics-method-note{margin:14px 0 0;color:#77848f;font-size:10px;line-height:1.55}
.statistics-chart-list{display:grid;gap:9px}.statistics-chart-row{display:grid;grid-template-columns:58px minmax(0,1fr) minmax(55px,auto);align-items:center;gap:10px}.statistics-chart-label{color:#9aa6b2;font-size:10px}.statistics-chart-track{height:12px}.statistics-chart-track i{display:block;height:100%;border-radius:10px;background:linear-gradient(90deg,#7ba82b,var(--lime))}.statistics-chart-track.is-revenue i{background:linear-gradient(90deg,#3b9eb1,#69d8e6)}.statistics-chart-row strong{color:#dfe6ed;text-align:right;font-size:10px}
.statistics-two-columns{display:grid;grid-template-columns:1fr 1fr;gap:17px}.statistics-panel{margin-bottom:18px;min-width:0}.statistics-hour-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:6px 4px;align-items:end}.statistics-hour-item{display:flex;flex-direction:column;align-items:center;gap:5px;min-width:0}.statistics-hour-item>span,.statistics-hour-item>strong{font-size:8px;color:#95a1ad}.statistics-hour-item>i{display:flex;align-items:flex-end;justify-content:center;width:100%;height:72px;border-radius:4px;background:rgba(180,195,210,.07);overflow:hidden}.statistics-hour-item>i>b{display:block;width:100%;min-height:2px;border-radius:4px 4px 0 0;background:linear-gradient(0deg,#678d23,var(--lime))}.statistics-hour-item>strong{color:#e6edf3;font-weight:800}
.statistics-status-list,.statistics-zone-list,.statistics-ranking-list{display:grid;gap:13px}.statistics-status-row{display:grid;grid-template-columns:minmax(90px,1fr) 2fr 28px;align-items:center;gap:9px;color:#aab5bf;font-size:10px}.statistics-status-row strong{text-align:right;color:#eef2f6}.statistics-status-row i{display:block;height:100%;border-radius:10px}.status-green{background:#a7df44}.status-blue{background:#58c6d8}.status-violet{background:#ae91fa}.status-red{background:#e66d83}.statistics-ranking-list>div{display:grid;grid-template-columns:24px minmax(0,1fr) auto auto;align-items:center;gap:8px;padding:9px 0;border-bottom:1px solid rgba(180,195,210,.08)}.statistics-rank{color:var(--lime);font:800 13px var(--display)}.statistics-ranking-list strong{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#e4eaf0;font-size:10px}.statistics-ranking-list span:not(.statistics-rank),.statistics-ranking-list small{color:#8995a1;font-size:9px;white-space:nowrap}.statistics-zone-list>div{display:grid;grid-template-columns:minmax(70px,1fr) 2fr 25px;align-items:center;gap:9px;color:#aeb8c2;font-size:10px}.statistics-zone-list i{height:9px}.statistics-zone-list i b{display:block;height:100%;border-radius:10px;background:linear-gradient(90deg,#3b9eb1,#69d8e6)}.statistics-zone-list strong{text-align:right;color:#eef2f6}.statistics-empty{padding:23px;border:1px dashed rgba(180,195,210,.16);border-radius:7px;color:#8995a1;text-align:center;font-size:11px}
@media(max-width:900px){.statistics-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.statistics-two-columns{grid-template-columns:1fr}.statistics-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.statistics-filter-card,.statistics-section{padding:14px}.statistics-filter-grid{grid-template-columns:1fr}.statistics-filter-actions{align-items:flex-start}.statistics-kpi-grid{grid-template-columns:1fr 1fr}.statistics-kpi{padding:12px}.statistics-kpi strong{font-size:19px}.statistics-occupancy-layout{grid-template-columns:1fr}.statistics-current-grid{grid-template-columns:1fr 1fr}.statistics-section-heading{align-items:flex-start;flex-direction:column}.statistics-chart-row{grid-template-columns:46px minmax(0,1fr) 54px}.statistics-hour-grid{grid-template-columns:repeat(8,minmax(0,1fr))}}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const period = document.getElementById('statistics-period');
    const from = document.getElementById('statistics-from');
    const to = document.getElementById('statistics-to');
    if (!period || !from || !to) return;
    function syncDates() {
        const custom = period.value === 'custom';
        from.required = custom;
        to.required = custom;
        from.closest('label').classList.toggle('is-optional-date', !custom);
        to.closest('label').classList.toggle('is-optional-date', !custom);
    }
    period.addEventListener('change', syncDates);
    syncDates();
});
</script>
@endpush
