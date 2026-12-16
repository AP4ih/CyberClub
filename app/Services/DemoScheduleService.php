<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Computer;
use App\Models\User;
use App\Services\BookingNotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Maintains realistic sample bookings for the next seven days. Every row is one PC booking. */
class DemoScheduleService
{
    private const DEMO_EMAIL = 'demo@cyberclub.local';
    private const DEMO_PASSWORD = 'DemoCyber123!';
    private const BLOCKING_STATUSES = ['confirmed', 'in_progress'];
    private const RESERVATIONS_PER_DAY = 10;
    private const BUSY_SEATS_PER_PERIOD = 22;

    private const START_TIMES = [
        '00:30', '02:00', '04:30', '06:00', '08:30',
        '10:00', '12:30', '14:00', '15:00', '16:30',
        '18:00', '19:30', '21:00', '22:00', '23:00',
    ];

    private const DURATIONS = [60, 90, 120, 90, 60, 120, 90, 60, 120, 90];

    public function __construct(
        private readonly BookingPricingService $pricing,
        private readonly BookingNotificationService $notifications,
    ) {}

    public function ensureRollingWindow(): void
    {
        $allComputers = Computer::with('tariff')->orderBy('number')->get();
        $this->fillMissingHardwareSpecs($allComputers);
        $computers = $allComputers->filter(fn (Computer $computer) =>
            $computer->status === 'active' && $computer->tariff && $computer->tariff->is_active
        )->values();

        if ($computers->isEmpty()) {
            return;
        }

        $demoUser = User::firstOrCreate(
            ['email' => self::DEMO_EMAIL],
            [
                'name' => 'Демонстрационный клиент',
                'password' => Hash::make(self::DEMO_PASSWORD),
                'role' => 'client',
            ]
        );

        $today = now()->startOfDay();

        DB::transaction(function () use ($demoUser, $computers, $today) {
            User::whereKey($demoUser->id)->lockForUpdate()->first();

            $historyCutoff = $today->copy()->subDays(21);
            Booking::where('user_id', $demoUser->id)
                ->where('ends_at', '<', $historyCutoff)
                ->delete();

            for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
                $dayStart = $today->copy()->addDays($dayOffset);
                $dayEnd = $dayStart->copy()->addDay();

                // If today's 20:00 shift has already started, today's own block cannot
                // be backdated; seed tomorrow's 00:00–06:00 window directly instead.
                $previousNightStart = $dayStart->copy()->subDay()->setTime(20, 0);
                if ($dayOffset > 0 && $previousNightStart->lte(now())) {
                    $this->ensurePeriodCoverage($demoUser, $computers, $dayStart, '00:00', '06:00');
                }

                $created = Booking::where('user_id', $demoUser->id)
                    ->where('starts_at', '>=', $dayStart)
                    ->where('starts_at', '<', $dayEnd)
                    ->whereIn('status', self::BLOCKING_STATUSES)
                    ->count();

                // Keep the sample overlap case visible: tomorrow PC-01, 15:00–17:00.
                if ($dayOffset === 1 && $created < self::RESERVATIONS_PER_DAY) {
                    $pc01 = $computers->first(fn (Computer $computer) => (int) $computer->number === 1);
                    if ($pc01) {
                        $fixedStart = $dayStart->copy()->setTime(15, 0);
                        if ($fixedStart->gt(now()) && $this->createDemoBooking($demoUser, $pc01, $fixedStart, 120)) {
                            $created++;
                        }
                    }
                }

                $computerCount = $computers->count();
                for ($attempt = 0; $attempt < 120 && $created < self::RESERVATIONS_PER_DAY; $attempt++) {
                    $computerIndex = ($dayOffset * 13 + $attempt * 7) % $computerCount;
                    $computer = $computers->get($computerIndex);
                    if (!$computer) {
                        continue;
                    }

                    $timeIndex = ($attempt * 3 + $dayOffset * 2) % count(self::START_TIMES);
                    $durationIndex = ($attempt + $dayOffset) % count(self::DURATIONS);
                    $start = $dayStart->copy()->setTimeFromTimeString(self::START_TIMES[$timeIndex]);
                    $duration = self::DURATIONS[$durationIndex];

                    if ($start->lte(now())) {
                        continue;
                    }

                    if ($this->createDemoBooking($demoUser, $computer, $start, $duration)) {
                        $created++;
                    }
                }

                // Keep the demo calendar visibly active at night as well as during the day.
                // Existing demo/user bookings are never removed or overwritten.
                $nightCount = Booking::query()
                    ->where('user_id', $demoUser->id)
                    ->where('starts_at', '>=', $dayStart)
                    ->where('starts_at', '<', $dayEnd)
                    ->whereIn('status', self::BLOCKING_STATUSES)
                    ->where(function ($query) {
                        $query->whereTime('starts_at', '<', '06:00:00')
                            ->orWhereTime('starts_at', '>=', '19:00:00');
                    })
                    ->count();

                $nightExamples = [
                    ['time' => '01:30', 'duration' => 90],
                    ['time' => '04:00', 'duration' => 60],
                    ['time' => '20:30', 'duration' => 120],
                    ['time' => '22:30', 'duration' => 90],
                ];

                $nightAttempt = 0;
                foreach ($nightExamples as $example) {
                    if ($nightCount >= 3) {
                        break;
                    }

                    $nightStart = $dayStart->copy()->setTimeFromTimeString($example['time']);
                    if ($nightStart->lte(now())) {
                        continue;
                    }

                    $computerIndex = ($dayOffset * 5 + 11 + $nightAttempt * 9) % $computers->count();
                    $nightComputer = $computers->get($computerIndex);
                    $nightAttempt++;

                    if ($nightComputer && $this->createDemoBooking(
                        $demoUser,
                        $nightComputer,
                        $nightStart,
                        $example['duration']
                    )) {
                        $nightCount++;
                    }
                }

                // Cover the full day in three non-overlapping blocks, including the night.
                $this->ensurePeriodCoverage($demoUser, $computers, $dayStart, '06:00', '13:00');
                $this->ensurePeriodCoverage($demoUser, $computers, $dayStart, '13:00', '20:00');
                $this->ensurePeriodCoverage($demoUser, $computers, $dayStart, '20:00', '06:00');
            }
        }, 3);
    }

    private function ensurePeriodCoverage(User $demoUser, $computers, Carbon $day, string $from, string $until): void
    {
        $periodStart = $day->copy()->setTimeFromTimeString($from);
        $periodEnd = $day->copy()->setTimeFromTimeString($until);
        if ($periodEnd->lte($periodStart)) {
            $periodEnd->addDay();
        }
        if ($periodEnd->lte(now())) {
            return;
        }

        if ($periodStart->lte(now())) {
            return;
        }

        $target = min(self::BUSY_SEATS_PER_PERIOD, $computers->count());
        $desiredComputerIds = $this->distributedComputerIds($computers, $target, $day, $from);
        $activeComputerIds = $computers->pluck('id')->map(fn ($id) => (int) $id)->all();
        $currentBookings = Booking::query()
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->whereIn('computer_id', $activeComputerIds)
            ->where('starts_at', '<', $periodEnd)
            ->where('ends_at', '>', $periodStart)
            ->get(['id', 'computer_id', 'user_id', 'comment', 'starts_at', 'ends_at']);

        // Never displace a non-simulator booking. Keep its PC represented as occupied.
        $forcedIds = $currentBookings->where('user_id', '!=', $demoUser->id)
            ->pluck('computer_id')->map(fn ($id) => (int) $id)->unique()->all();
        $desiredComputerIds = array_values(array_unique(array_merge($desiredComputerIds, $forcedIds)));

        // Remove excess or short simulator reservations so each selected PC stays busy
        // throughout the entire block, and free PCs are scattered through every zone.
        $desiredLookup = array_fill_keys($desiredComputerIds, true);
        $toCancel = $currentBookings->filter(function (Booking $booking) use ($desiredLookup, $periodStart, $periodEnd, $demoUser) {
            if ((int) $booking->user_id !== (int) $demoUser->id || $booking->comment !== 'Демонстрационное бронирование.') {
                return false;
            }

            $isDesired = isset($desiredLookup[(int) $booking->computer_id]);
            $coversBlock = $booking->starts_at->equalTo($periodStart) && $booking->ends_at->equalTo($periodEnd);
            return !$isDesired || !$coversBlock;
        })->pluck('id');
        if ($toCancel->isNotEmpty()) {
            Booking::whereIn('id', $toCancel)->update(['status' => 'cancelled']);
        }

        $occupiedIds = Booking::query()
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->whereIn('computer_id', $activeComputerIds)
            ->where('starts_at', '<', $periodEnd)
            ->where('ends_at', '>', $periodStart)
            ->distinct()->pluck('computer_id')->map(fn ($id) => (int) $id)->all();
        $computerById = $computers->keyBy(fn (Computer $computer) => (int) $computer->id);
        foreach ($desiredComputerIds as $computerId) {
            if (in_array($computerId, $occupiedIds, true)) {
                continue;
            }

            $computer = $computerById->get($computerId);
            if ($computer && $this->createDemoBooking(
                $demoUser,
                $computer,
                $periodStart,
                $periodStart->diffInMinutes($periodEnd)
            )) {
                $occupiedIds[] = $computerId;
            }
        }
    }

    private function distributedComputerIds($computers, int $target, Carbon $day, string $from): array
    {
        $groups = $computers->groupBy(fn (Computer $computer) => $this->zoneFor($computer));
        $total = max(1, $computers->count());
        $hour = (int) substr($from, 0, 2);
        $nightOffset = ($hour >= 20 || $hour < 6) ? 11 : 0;
        $rotation = ($day->dayOfYear * 5 + $nightOffset);
        $quotas = [];
        $remainders = [];
        $assigned = 0;

        foreach ($groups as $zone => $group) {
            $exact = $target * $group->count() / $total;
            $quotas[$zone] = min($group->count(), (int) floor($exact));
            $remainders[$zone] = $exact - floor($exact);
            $assigned += $quotas[$zone];
        }

        arsort($remainders);
        foreach (array_keys($remainders) as $zone) {
            if ($assigned >= $target) break;
            if ($quotas[$zone] < $groups[$zone]->count()) {
                $quotas[$zone]++;
                $assigned++;
            }
        }

        $selected = [];
        foreach ($groups as $zone => $group) {
            $items = $group->values();
            $count = $quotas[$zone] ?? 0;
            if ($count <= 0) continue;
            if ($count >= $items->count()) {
                array_push($selected, ...$items->pluck('id')->map(fn ($id) => (int) $id)->all());
                continue;
            }

            for ($index = 0; $index < $count; $index++) {
                $spreadIndex = (int) floor(($index + 0.5) * $items->count() / $count);
                $rotatedIndex = ($spreadIndex + $rotation) % $items->count();
                $selected[] = (int) $items->get($rotatedIndex)->id;
            }
        }

        return $selected;
    }

    private function zoneFor(Computer $computer): string
    {
        $name = mb_strtoupper((string) $computer->tariff?->name);
        return match ($name) {
            'CORE', 'STANDARD', 'СТАНДАРТ' => 'CORE',
            'PRO', 'ПРО' => 'PRO',
            'VIP', 'ВИП' => 'VIP',
            default => ((int) $computer->number <= 24 ? 'CORE' : ((int) $computer->number <= 36 ? 'PRO' : 'VIP')),
        };
    }

    private function fillMissingHardwareSpecs($computers): void
    {
        foreach ($computers as $computer) {
            if ((int) $computer->number <= 24) {
                $defaults = [
                    'cpu' => 'AMD Ryzen 5 5600',
                    'gpu' => 'NVIDIA GeForce RTX 4060',
                    'ram' => '16 GB DDR4',
                    'monitor' => '24" Full HD / 165 Hz',
                    'description' => 'Сбалансированная игровая конфигурация для популярных онлайн-игр.',
                ];
            } elseif ((int) $computer->number <= 36) {
                $defaults = [
                    'cpu' => 'AMD Ryzen 7 7700',
                    'gpu' => 'NVIDIA GeForce RTX 4070',
                    'ram' => '32 GB DDR5',
                    'monitor' => '27" QHD / 240 Hz',
                    'description' => 'Более мощная конфигурация для соревновательных игр и высокого FPS.',
                ];
            } else {
                $defaults = [
                    'cpu' => 'AMD Ryzen 7 7800X3D',
                    'gpu' => 'NVIDIA GeForce RTX 4080 SUPER',
                    'ram' => '32 GB DDR5',
                    'monitor' => '27" QHD / 240 Hz',
                    'description' => 'Премиальная игровая конфигурация с повышенным уровнем комфорта.',
                ];
            }

            $changes = [];
            foreach ($defaults as $field => $value) {
                if (blank($computer->{$field})) {
                    $changes[$field] = $value;
                }
            }
            if ($changes) {
                $computer->update($changes);
            }
        }
    }

    private function createDemoBooking(User $demoUser, Computer $computer, Carbon $start, int $durationMinutes): bool
    {
        $lockedComputer = Computer::with('tariff')->whereKey($computer->id)->lockForUpdate()->first();
        if (!$lockedComputer || $lockedComputer->status !== 'active' || !$lockedComputer->tariff || !$lockedComputer->tariff->is_active) {
            return false;
        }

        $end = $start->copy()->addMinutes($durationMinutes);
        $conflict = Booking::where('computer_id', $lockedComputer->id)
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();

        if ($conflict) {
            return false;
        }

        $rate = (float) $lockedComputer->tariff->price_per_hour;
        $quote = $this->pricing->quote($rate, $start, $durationMinutes);
        $booking = Booking::create([
            'user_id' => $demoUser->id,
            'computer_id' => $lockedComputer->id,
            'tariff_id' => $lockedComputer->tariff_id,
            'hourly_rate' => $rate,
            'starts_at' => $start,
            'ends_at' => $end,
            'duration_hours' => (int) ceil($durationMinutes / 60),
            'duration_minutes' => $durationMinutes,
            'total_price' => $quote['total_price'],
            'discount_amount' => $quote['discount_amount'],
            'day_discount_amount' => $quote['day_discount_amount'],
            'status' => 'confirmed',
            'comment' => 'Демонстрационное бронирование.',
        ]);
        $this->notifications->adminBookingCreated($booking->fresh());

        return true;
    }
}
