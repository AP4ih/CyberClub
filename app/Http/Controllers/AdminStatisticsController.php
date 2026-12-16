<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminStatisticsController extends Controller
{
    private const STATUSES = ['confirmed', 'in_progress', 'completed', 'cancelled'];
    private const REVENUE_STATUSES = ['confirmed', 'in_progress', 'completed'];

    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $data = $this->buildReport($filters);
        $zones = DB::table('computers')->whereNotNull('zone')->where('zone', '<>', '')
            ->distinct()->orderBy('zone')->pluck('zone');
        $tariffs = DB::table('tariffs')->orderBy('price_per_hour')->get(['id', 'name', 'price_per_hour']);

        return view('admin.statistics', compact('filters', 'data', 'zones', 'tariffs'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $data = $this->buildReport($filters);
        $filename = 'cyberclub-statistics-' . $filters['from'] . '-to-' . $filters['to'] . '.csv';

        return response()->streamDownload(function () use ($data, $filters) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM helps desktop spreadsheet applications display Cyrillic correctly.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Показатель', 'Значение'], ';');
            fputcsv($out, ['Период', $filters['from'] . ' — ' . $filters['to']], ';');
            fputcsv($out, ['Всего бронирований', $data['metrics']['totalBookings']], ';');
            foreach ($data['statusLabels'] as $status => $label) {
                fputcsv($out, ['Бронирования: ' . $label, $data['metrics']['statuses'][$status] ?? 0], ';');
            }
            fputcsv($out, ['Уникальные клиенты', $data['metrics']['uniqueClients']], ';');
            fputcsv($out, ['Расчётная стоимость бронирований, ₽', number_format($data['metrics']['revenue'], 2, '.', '')], ';');
            fputcsv($out, ['Средняя стоимость бронирования, ₽', number_format($data['metrics']['averagePrice'], 2, '.', '')], ';');
            fputcsv($out, ['Средняя длительность, мин.', number_format($data['metrics']['averageDurationMinutes'], 1, '.', '')], ';');
            fputcsv($out, ['Активные компьютеры сейчас', $data['metrics']['activeComputers']], ';');
            fputcsv($out, ['Свободные компьютеры сейчас', $data['metrics']['freeComputers']], ';');
            fputcsv($out, ['Занятые компьютеры сейчас', $data['metrics']['busyComputers']], ';');
            fputcsv($out, ['Плановая загрузка зала, %', number_format($data['metrics']['occupancyPercent'], 2, '.', '')], ';');
            fputcsv($out, ['Забронированные компьютер-часы', number_format($data['metrics']['bookedComputerHours'], 2, '.', '')], ';');
            fputcsv($out, ['Доступные компьютер-часы (оценка)', number_format($data['metrics']['capacityComputerHours'], 2, '.', '')], ';');

            fputcsv($out, [], ';');
            fputcsv($out, ['Динамика периода', 'Количество броней', 'Расчётная стоимость, ₽'], ';');
            foreach ($data['series'] as $item) {
                fputcsv($out, [$this->csvSafe($item['label']), $item['count'], number_format($item['revenue'], 2, '.', '')], ';');
            }

            fputcsv($out, [], ';');
            fputcsv($out, ['Популярный час начала', 'Количество броней'], ';');
            foreach ($data['hourly'] as $item) {
                fputcsv($out, [$item['label'], $item['count']], ';');
            }

            fputcsv($out, [], ';');
            fputcsv($out, ['Компьютер', 'Количество броней', 'Забронировано минут'], ';');
            foreach ($data['topComputers'] as $item) {
                fputcsv($out, [$this->csvSafe($item->label), $item->booking_count, $item->booked_minutes], ';');
            }

            fputcsv($out, [], ';');
            fputcsv($out, ['Зона', 'Количество броней'], ';');
            foreach ($data['zones'] as $item) {
                fputcsv($out, [$this->csvSafe($item->label), $item->booking_count], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validatedFilters(Request $request): array
    {
        $data = $request->validate([
            'period' => ['nullable', 'in:today,last7,this_month,previous_month,custom'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'group_by' => ['nullable', 'in:auto,hour,day,month'],
            'status' => ['nullable', 'in:confirmed,in_progress,completed,cancelled'],
            'zone' => ['nullable', 'string', 'max:60'],
            'tariff_id' => ['nullable', 'integer', 'exists:tariffs,id'],
        ]);

        $period = $data['period'] ?? 'this_month';
        $today = now()->startOfDay();
        switch ($period) {
            case 'today':
                $from = $today->copy();
                $to = $today->copy();
                break;
            case 'last7':
                $from = $today->copy()->subDays(6);
                $to = $today->copy();
                break;
            case 'previous_month':
                $from = $today->copy()->subMonthNoOverflow()->startOfMonth();
                $to = $from->copy()->endOfMonth();
                break;
            case 'custom':
                if (empty($data['from']) || empty($data['to'])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'from' => 'Для произвольного периода укажи обе даты: «с» и «по».',
                    ]);
                }
                $from = Carbon::createFromFormat('Y-m-d', $data['from'], config('app.timezone'))->startOfDay();
                $to = Carbon::createFromFormat('Y-m-d', $data['to'], config('app.timezone'))->startOfDay();
                if ($from->gt($to)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'to' => 'Дата окончания не может быть раньше даты начала.',
                    ]);
                }
                if ($from->diffInDays($to) > 730) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'to' => 'Для одного отчёта можно выбрать период не более двух лет.',
                    ]);
                }
                break;
            case 'this_month':
            default:
                $from = $today->copy()->startOfMonth();
                $to = $today->copy()->endOfMonth();
                $period = 'this_month';
                break;
        }

        return [
            'period' => $period,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'group_by' => $data['group_by'] ?? 'auto',
            'status' => $data['status'] ?? null,
            'zone' => $data['zone'] ?? null,
            'tariff_id' => isset($data['tariff_id']) ? (int) $data['tariff_id'] : null,
        ];
    }

    private function buildReport(array $filters): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $filters['from'], config('app.timezone'))->startOfDay();
        $end = Carbon::createFromFormat('Y-m-d', $filters['to'], config('app.timezone'))->addDay()->startOfDay();
        $days = $start->diffInDays($end);
        $groupBy = $filters['group_by'];
        if ($groupBy === 'auto') {
            $groupBy = $days <= 1 ? 'hour' : ($days <= 62 ? 'day' : 'month');
        }

        $base = $this->periodBookings($start, $end, $filters);
        $totalBookings = (clone $base)->count();
        $uniqueClients = (clone $base)->distinct()->count('b.user_id');

        $statusCounts = (clone $base)
            ->selectRaw('b.status as status, COUNT(*) as aggregate')
            ->groupBy('b.status')
            ->pluck('aggregate', 'status')
            ->all();
        $statusLabels = [
            'confirmed' => 'Подтверждённые',
            'in_progress' => 'В процессе',
            'completed' => 'Завершённые',
            'cancelled' => 'Отменённые',
        ];
        $statuses = [];
        foreach (self::STATUSES as $status) {
            $statuses[$status] = (int) ($statusCounts[$status] ?? 0);
        }

        $revenueQuery = (clone $base)->whereIn('b.status', self::REVENUE_STATUSES);
        $revenue = (float) (clone $revenueQuery)->sum('b.total_price');
        $revenueCount = (clone $revenueQuery)->count();
        $averagePrice = $revenueCount > 0 ? $revenue / $revenueCount : 0.0;
        $averageDuration = (float) ((clone $revenueQuery)->avg(DB::raw('COALESCE(b.duration_minutes, b.duration_hours * 60)')) ?? 0);

        $activeComputers = $this->activeComputerQuery($filters)->count('c.id');
        $now = now();
        $busyComputers = $this->activeComputerQuery($filters)
            ->whereExists(function ($query) use ($now) {
                $query->selectRaw('1')->from('bookings as current_booking')
                    ->whereColumn('current_booking.computer_id', 'c.id')
                    ->whereIn('current_booking.status', ['confirmed', 'in_progress'])
                    ->where('current_booking.starts_at', '<=', $now)
                    ->where('current_booking.ends_at', '>', $now);
            })
            ->count('c.id');
        $freeComputers = max(0, (int) $activeComputers - (int) $busyComputers);

        $occupiedQuery = $this->filteredBookings($filters)
            ->whereIn('b.status', self::REVENUE_STATUSES)
            ->where('b.starts_at', '<', $end)
            ->where('b.ends_at', '>', $start);
        $occupiedMinutes = (int) ((clone $occupiedQuery)->selectRaw(
            'COALESCE(SUM(GREATEST(0, TIMESTAMPDIFF(MINUTE, GREATEST(b.starts_at, ?), LEAST(b.ends_at, ?)))), 0) as occupied_minutes',
            [$start->toDateTimeString(), $end->toDateTimeString()]
        )->value('occupied_minutes') ?? 0);
        $periodHours = $start->diffInMinutes($end) / 60;
        $capacityHours = (float) $activeComputers * $periodHours;
        $bookedHours = $occupiedMinutes / 60;
        $occupancy = $capacityHours > 0 ? min(100, ($bookedHours / $capacityHours) * 100) : 0.0;

        $series = $this->periodSeries($base, $revenueQuery, $start, $end, $groupBy);
        $hourlyRows = (clone $base)
            ->whereIn('b.status', self::REVENUE_STATUSES)
            ->selectRaw('HOUR(b.starts_at) as bucket, COUNT(*) as booking_count')
            ->groupByRaw('HOUR(b.starts_at)')
            ->get()->keyBy('bucket');
        $hourly = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $hourly[] = [
                'label' => sprintf('%02d:00', $hour),
                'count' => (int) ($hourlyRows->get($hour)->booking_count ?? 0),
            ];
        }

        $topComputers = (clone $base)
            ->whereIn('b.status', self::REVENUE_STATUSES)
            ->selectRaw("c.id, CONCAT('PC-', LPAD(c.number, 2, '0'), ' · ', c.name) as label, COUNT(*) as booking_count, COALESCE(SUM(COALESCE(b.duration_minutes, b.duration_hours * 60)), 0) as booked_minutes")
            ->groupBy('c.id', 'c.number', 'c.name')
            ->orderByDesc('booking_count')
            ->orderByDesc('booked_minutes')
            ->limit(10)->get();

        $zones = (clone $base)
            ->whereIn('b.status', self::REVENUE_STATUSES)
            ->selectRaw("COALESCE(NULLIF(c.zone, ''), t.name, 'Без зоны') as label, COUNT(*) as booking_count")
            ->groupByRaw("COALESCE(NULLIF(c.zone, ''), t.name, 'Без зоны')")
            ->orderByDesc('booking_count')->get();

        $periodLabel = Carbon::parse($filters['from'])->format('d.m.Y') . ' — ' . Carbon::parse($filters['to'])->format('d.m.Y');
        $metrics = [
            'totalBookings' => (int) $totalBookings,
            'statuses' => $statuses,
            'uniqueClients' => (int) $uniqueClients,
            'revenue' => $revenue,
            'averagePrice' => $averagePrice,
            'averageDurationMinutes' => $averageDuration,
            'activeComputers' => (int) $activeComputers,
            'busyComputers' => (int) $busyComputers,
            'freeComputers' => (int) $freeComputers,
            'occupancyPercent' => $occupancy,
            'bookedComputerHours' => $bookedHours,
            'capacityComputerHours' => $capacityHours,
        ];

        return compact('metrics', 'statusLabels', 'series', 'hourly', 'topComputers', 'zones', 'groupBy', 'periodLabel');
    }

    private function periodSeries(Builder $base, Builder $revenueQuery, Carbon $start, Carbon $end, string $groupBy): array
    {
        $expression = match ($groupBy) {
            'hour' => 'HOUR(b.starts_at)',
            'month' => "DATE_FORMAT(b.starts_at, '%Y-%m')",
            default => 'DATE(b.starts_at)',
        };

        $counts = (clone $base)->selectRaw($expression . ' as bucket, COUNT(*) as amount')
            ->groupByRaw($expression)->get()->keyBy('bucket');
        $revenues = (clone $revenueQuery)->selectRaw($expression . ' as bucket, COALESCE(SUM(b.total_price), 0) as amount')
            ->groupByRaw($expression)->get()->keyBy('bucket');

        $keys = [];
        if ($groupBy === 'hour') {
            $keys = range(0, 23);
        } elseif ($groupBy === 'month') {
            $cursor = $start->copy()->startOfMonth();
            $last = $end->copy()->subDay()->startOfMonth();
            while ($cursor->lte($last)) {
                $keys[] = $cursor->format('Y-m');
                $cursor->addMonth();
            }
        } else {
            $cursor = $start->copy()->startOfDay();
            $last = $end->copy()->subDay()->startOfDay();
            while ($cursor->lte($last)) {
                $keys[] = $cursor->toDateString();
                $cursor->addDay();
            }
        }

        $series = [];
        foreach ($keys as $key) {
            $count = (int) ($counts->get($key)->amount ?? 0);
            $revenue = (float) ($revenues->get($key)->amount ?? 0);
            if ($groupBy === 'hour') {
                $label = sprintf('%02d:00', (int) $key);
            } elseif ($groupBy === 'month') {
                $label = Carbon::createFromFormat('Y-m', (string) $key)->format('m.Y');
            } else {
                $label = Carbon::parse((string) $key)->format('d.m');
            }
            $series[] = ['label' => $label, 'count' => $count, 'revenue' => $revenue];
        }

        $max = max(1, ...array_column($series, 'count'));
        foreach ($series as &$item) {
            $item['percent'] = (int) round(($item['count'] / $max) * 100);
        }
        unset($item);

        $maxRevenue = max(1, ...array_column($series, 'revenue'));
        foreach ($series as &$item) {
            $item['revenuePercent'] = (int) round(($item['revenue'] / $maxRevenue) * 100);
        }
        unset($item);

        return $series;
    }

    private function periodBookings(Carbon $start, Carbon $end, array $filters): Builder
    {
        return $this->filteredBookings($filters)
            ->where('b.starts_at', '>=', $start)
            ->where('b.starts_at', '<', $end);
    }

    private function filteredBookings(array $filters): Builder
    {
        $query = DB::table('bookings as b')
            ->join('computers as c', 'c.id', '=', 'b.computer_id')
            ->leftJoin('tariffs as t', 't.id', '=', 'b.tariff_id');

        if (!empty($filters['status'])) {
            $query->where('b.status', $filters['status']);
        }
        if (!empty($filters['zone'])) {
            $query->where('c.zone', $filters['zone']);
        }
        if (!empty($filters['tariff_id'])) {
            $query->where('b.tariff_id', $filters['tariff_id']);
        }

        return $query;
    }

    private function activeComputerQuery(array $filters): Builder
    {
        $query = DB::table('computers as c')
            ->join('tariffs as t', 't.id', '=', 'c.tariff_id')
            ->where('c.status', 'active')
            ->where('t.is_active', 1);

        if (!empty($filters['zone'])) {
            $query->where('c.zone', $filters['zone']);
        }
        if (!empty($filters['tariff_id'])) {
            $query->where('c.tariff_id', $filters['tariff_id']);
        }

        return $query;
    }

    private function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value;
    }
}
