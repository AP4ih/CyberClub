<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Computer;
use App\Services\DemoScheduleService;
use App\Services\BookingNotificationService;
use App\Services\BookingPricingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    private const BLOCKING_STATUSES = ['confirmed', 'in_progress'];

    private const PROMO_CODES = [
        'START5' => ['type' => 'percent', 'value' => 5, 'label' => 'Скидка 5%'],
        'NIGHT10' => ['type' => 'percent', 'value' => 10, 'label' => 'Скидка 10%'],
        'EXTRA30' => ['type' => 'bonus', 'value' => 30, 'label' => '+30 минут бесплатно'],
    ];

    public function create(Request $request, DemoScheduleService $demoSchedule)
    {
        // Keep the demonstration schedule current, but every demo entry is now
        // a normal, independent booking for exactly one computer.
        $demoSchedule->ensureRollingWindow();

        $computers = Computer::with('tariff')->orderBy('number')->get();
        $stationGroups = ['CORE' => collect(), 'PRO' => collect(), 'VIP' => collect()];

        foreach ($computers as $computer) {
            $name = mb_strtoupper((string) ($computer->tariff?->name ?? ''));
            $zone = match ($name) {
                'CORE', 'STANDARD', 'СТАНДАРТ' => 'CORE',
                'PRO', 'ПРО' => 'PRO',
                'VIP', 'ВИП' => 'VIP',
                default => ((int) $computer->number <= 24 ? 'CORE' : ((int) $computer->number <= 36 ? 'PRO' : 'VIP')),
            };
            $stationGroups[$zone]->push($computer);
        }

        $defaultStart = $this->nextBookingStart();
        $requestedStart = old('starts_at', $request->query('starts_at'));
        try {
            $selectedStart = $requestedStart
                ? Carbon::parse($requestedStart, config('app.timezone'))
                : $defaultStart->copy();
        } catch (\Throwable $exception) {
            $selectedStart = $defaultStart->copy();
        }

        $lastBookableDay = now()->startOfDay()->addDays(6)->endOfDay();
        if ($selectedStart->lte(now()) || $selectedStart->gt($lastBookableDay)) {
            $selectedStart = $defaultStart->copy();
        }

        $selectedComputerId = old('computer_id', $request->query('computer_id'));
        $selectedComputerId = $selectedComputerId && $computers->contains('id', (int) $selectedComputerId)
            ? (int) $selectedComputerId
            : null;

        $durationMinutes = (int) old('duration_minutes', $request->query('duration_minutes', 120));
        if ($durationMinutes < 30 || $durationMinutes > 720 || $durationMinutes % 30 !== 0) {
            $durationMinutes = 120;
        }

        $timeSlots = [];
        for ($minutes = 0; $minutes <= 23 * 60 + 30; $minutes += 30) {
            $hour = intdiv($minutes, 60);
            $minute = $minutes % 60;
            $time = sprintf('%02d:%02d', $hour, $minute);
            $timeSlots[] = ['time' => $time, 'period' => ($hour >= 19 || $hour < 6) ? 'night' : 'day'];
        }

        return view('bookings.create', compact(
            'computers', 'stationGroups', 'selectedStart', 'selectedComputerId', 'durationMinutes', 'timeSlots'
        ));
    }

    /** Availability of every computer for the chosen start and duration. */
    public function availability(Request $request)
    {
        $data = $request->validate([
            'starts_at' => ['required', 'date', 'after:now'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:750'],
        ]);
        $this->ensureThirtyMinuteDuration((int) $data['duration_minutes']);

        $start = Carbon::parse($data['starts_at'], config('app.timezone'));
        $this->ensureBookableWindow($start);
        $this->ensureHalfHourStart($start);
        $end = $start->copy()->addMinutes((int) $data['duration_minutes']);

        $busyIds = Booking::query()
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->pluck('computer_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $computers = Computer::with('tariff')->orderBy('number')->get()->map(function (Computer $computer) use ($busyIds) {
            $classActive = (bool) ($computer->tariff && $computer->tariff->is_active);
            $hardwareActive = $computer->status === 'active' && $classActive;
            $busy = in_array((int) $computer->id, $busyIds, true);

            return [
                'id' => (int) $computer->id,
                'available' => $hardwareActive && !$busy,
                'busy' => $hardwareActive && $busy,
                'status' => $computer->status,
                'class_active' => $classActive,
                'class_name' => $computer->tariff?->name,
                'price_per_hour' => $computer->tariff?->price_per_hour,
            ];
        });

        return response()->json(['computers' => $computers])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /** Availability of start-time slots for one selected computer, or for the room before selection. */
    public function timeSlots(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:750'],
            'computer_id' => ['nullable', 'integer', 'exists:computers,id'],
        ]);
        $this->ensureThirtyMinuteDuration((int) $data['duration_minutes']);

        $dayStart = Carbon::createFromFormat('Y-m-d H:i:s', $data['date'] . ' 00:00:00', config('app.timezone'));
        if ($dayStart->gt(now()->startOfDay()->addDays(6))) {
            throw ValidationException::withMessages(['date' => 'Бронирование доступно на ближайшие 7 календарных дней.']);
        }
        $windowEnd = $dayStart->copy()->addDays(2);

        $computers = Computer::with('tariff')->orderBy('number')->get();
        $activeComputers = $computers->filter(fn (Computer $computer) =>
            $computer->status === 'active' && $computer->tariff && $computer->tariff->is_active
        )->values();
        $selectedComputerId = !empty($data['computer_id']) ? (int) $data['computer_id'] : null;
        $selectedComputerIsActive = $selectedComputerId !== null
            && $activeComputers->contains(fn (Computer $computer) => (int) $computer->id === $selectedComputerId);

        $bookingsByComputer = Booking::query()
            ->whereIn('computer_id', $activeComputers->pluck('id'))
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->where('starts_at', '<', $windowEnd)
            ->where('ends_at', '>', $dayStart)
            ->get(['computer_id', 'starts_at', 'ends_at'])
            ->groupBy(fn (Booking $booking) => (int) $booking->computer_id);

        $slots = [];
        for ($minutesOfDay = 0; $minutesOfDay <= 23 * 60 + 30; $minutesOfDay += 30) {
            $hour = intdiv($minutesOfDay, 60);
            $minute = $minutesOfDay % 60;
            $time = sprintf('%02d:%02d', $hour, $minute);
            $start = $dayStart->copy()->setTime($hour, $minute, 0);
            $end = $start->copy()->addMinutes((int) $data['duration_minutes']);
            $isFuture = $start->gt(now());

            $freeIds = [];
            if ($isFuture) {
                foreach ($activeComputers as $computer) {
                    $computerId = (int) $computer->id;
                    $conflict = ($bookingsByComputer->get($computerId) ?? collect())->contains(
                        fn (Booking $booking) => $booking->starts_at->lt($end) && $booking->ends_at->gt($start)
                    );
                    if (!$conflict) {
                        $freeIds[] = $computerId;
                    }
                }
            }

            $selectedAvailable = $selectedComputerId === null
                ? count($freeIds) > 0
                : ($selectedComputerIsActive && in_array($selectedComputerId, $freeIds, true));

            $slots[] = [
                'time' => $time,
                'period' => ($hour >= 19 || $hour < 6) ? 'night' : 'day',
                'available' => $selectedAvailable,
                'available_count' => count($freeIds),
            ];
        }

        return response()->json([
            'date' => $data['date'],
            'duration_minutes' => (int) $data['duration_minutes'],
            'computer_id' => $selectedComputerId,
            'slots' => $slots,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /** Create exactly one booking for exactly one computer. */
    public function store(Request $request, BookingNotificationService $notifications, BookingPricingService $pricing)
    {
        $data = $request->validate([
            'computer_id' => ['required', 'integer', 'exists:computers,id'],
            'starts_at' => ['required', 'date', 'after:now'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:720'],
            'comment' => ['nullable', 'string', 'max:500'],
            'promo_code' => ['nullable', 'string', 'max:32'],
        ]);
        $this->ensureThirtyMinuteDuration((int) $data['duration_minutes']);

        $promoCode = strtoupper(trim((string) ($data['promo_code'] ?? '')));
        $promo = $promoCode !== '' ? (self::PROMO_CODES[$promoCode] ?? null) : null;
        if ($promoCode !== '' && !$promo) {
            throw ValidationException::withMessages([
                'promo_code' => 'Такого промокода нет или он введён неправильно.',
            ]);
        }

        $requestedDuration = (int) $data['duration_minutes'];
        $bonusMinutes = $promo && $promo['type'] === 'bonus' ? (int) $promo['value'] : 0;
        $bookedDuration = $requestedDuration + $bonusMinutes;

        $start = Carbon::parse($data['starts_at'], config('app.timezone'));
        $this->ensureBookableWindow($start);
        $this->ensureHalfHourStart($start);
        $end = $start->copy()->addMinutes($bookedDuration);
        $computerId = (int) $data['computer_id'];

        $booking = DB::transaction(function () use ($data, $start, $end, $computerId, $requestedDuration, $bookedDuration, $bonusMinutes, $promoCode, $promo, $pricing) {
            // This row lock serializes reservation attempts for the same computer.
            // Every reservation path (customer and admin) locks this row before checking overlap.
            $computer = Computer::with('tariff')->whereKey($computerId)->lockForUpdate()->firstOrFail();

            if ($computer->status !== 'active') {
                throw ValidationException::withMessages(['computer_id' => 'Этот компьютер временно находится на обслуживании.']);
            }
            if (!$computer->tariff || !$computer->tariff->is_active) {
                throw ValidationException::withMessages(['computer_id' => 'Для этого компьютера не настроен действующий тариф.']);
            }

            $conflict = $this->findBookingConflict($computerId, $start, $end);
            if ($conflict) {
                $label = 'PC-' . str_pad((string) $computer->number, 2, '0', STR_PAD_LEFT);
                throw ValidationException::withMessages([
                    'starts_at' => $label . ' уже забронирован с ' . $conflict->starts_at->format('H:i')
                        . ' до ' . $conflict->ends_at->format('H:i') . '. Выбери другое время.',
                ]);
            }

            $hourlyRate = (float) $computer->tariff->price_per_hour;
            $quote = $pricing->quote($hourlyRate, $start, $requestedDuration, $promo);

            return Booking::create([
                'user_id' => auth()->id(),
                'computer_id' => $computer->id,
                'tariff_id' => $computer->tariff->id,
                'hourly_rate' => $hourlyRate,
                'starts_at' => $start,
                'ends_at' => $end,
                'duration_hours' => (int) ceil($bookedDuration / 60),
                'duration_minutes' => $bookedDuration,
                'total_price' => $quote['total_price'],
                'promo_code' => $promoCode !== '' ? $promoCode : null,
                'discount_amount' => $quote['discount_amount'],
                'day_discount_amount' => $quote['day_discount_amount'],
                'bonus_minutes' => $bonusMinutes,
                'status' => 'confirmed',
                'comment' => $data['comment'] ?? null,
            ]);
        }, 3);

        $notifications->bookingCreated($booking->fresh());
        $pcLabel = 'PC-' . str_pad((string) $booking->computer->number, 2, '0', STR_PAD_LEFT);
        return redirect()->route('account')->with(
            'success',
            $pcLabel . ' забронирован на ' . $start->format('d.m.Y') . ' с ' . $start->format('H:i') . ' до ' . $end->format('H:i') . '.' . ($booking->promo_code ? ' Промокод ' . $booking->promo_code . ' применён.' : '')
        );
    }

    public function cancel(Booking $booking, BookingNotificationService $notifications)
    {
        abort_unless($booking->user_id === auth()->id() || auth()->user()->isAdmin(), 403);

        DB::transaction(function () use ($booking) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'confirmed' || $locked->starts_at->isPast()) {
                throw ValidationException::withMessages(['booking' => 'Это бронирование уже нельзя отменить.']);
            }
            $locked->update(['status' => 'cancelled']);
        });

        $notifications->bookingCancelled($booking->fresh(), auth()->user()->isAdmin());

        return back()->with('success', 'Бронирование отменено. Компьютер снова доступен на этот интервал.');
    }

    private function findBookingConflict(int $computerId, Carbon $start, Carbon $end, ?int $exceptBookingId = null): ?Booking
    {
        return Booking::query()
            ->where('computer_id', $computerId)
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->when($exceptBookingId, fn ($query) => $query->where('id', '!=', $exceptBookingId))
            ->orderBy('starts_at')
            ->first(['id', 'starts_at', 'ends_at']);
    }

    private function ensureBookableWindow(Carbon $start): void
    {
        if ($start->lt(now()) || $start->gte(now()->startOfDay()->addDays(7))) {
            throw ValidationException::withMessages(['starts_at' => 'Бронирование доступно на ближайшие 7 календарных дней.']);
        }
    }

    private function ensureHalfHourStart(Carbon $start): void
    {
        if (!in_array((int) $start->format('i'), [0, 30], true) || (int) $start->format('s') !== 0) {
            throw ValidationException::withMessages(['starts_at' => 'Время начала должно быть выбрано с шагом 30 минут.']);
        }
    }

    private function ensureThirtyMinuteDuration(int $minutes): void
    {
        if ($minutes < 30 || $minutes > 750 || $minutes % 30 !== 0) {
            throw ValidationException::withMessages(['duration_minutes' => 'Продолжительность должна быть от 30 минут до 12 часов 30 минут с шагом 30 минут.']);
        }
    }

    private function nextBookingStart(): Carbon
    {
        // The club is open around the clock. Offer the next half-hour slot
        // regardless of the current hour, including after midnight.
        $start = now()->copy()->startOfMinute();
        $start->addMinutes(30 - ($start->minute % 30));

        return $start->second(0);
    }
}
