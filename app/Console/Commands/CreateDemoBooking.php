<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Computer;
use App\Models\User;
use App\Services\BookingNotificationService;
use App\Services\BookingPricingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreateDemoBooking extends Command
{
    protected $signature = 'cyberclub:simulate-booking';
    protected $description = 'Create one non-overlapping reservation for a demo client';

    private const BLOCKING_STATUSES = ['confirmed', 'in_progress'];
    private const DURATIONS = [60, 90, 120];
    private const BUSY_SEAT_CEILING = 30;

    public function handle(BookingNotificationService $notifications, BookingPricingService $pricing): int
    {
        $demoUser = User::where('email', 'like', 'cyber.demo.%@cyberclub.local')
            ->inRandomOrder()
            ->first();

        if (!$demoUser) {
            $this->warn('Demo clients are not seeded yet; no reservation was created.');
            return self::SUCCESS;
        }

        $computerIds = Computer::query()
            ->where('status', 'active')
            ->whereHas('tariff', fn ($query) => $query->where('is_active', true))
            ->pluck('id')
            ->shuffle()
            ->all();

        if (!$computerIds) {
            $this->warn('There are no active computers; no reservation was created.');
            return self::SUCCESS;
        }

        for ($attempt = 0; $attempt < 120; $attempt++) {
            $start = $this->randomStart();
            if ($start->lte(now())) {
                continue;
            }

            $duration = self::DURATIONS[array_rand(self::DURATIONS)];
            $end = $start->copy()->addMinutes($duration);

            $occupiedSeats = Booking::query()
                ->whereIn('status', self::BLOCKING_STATUSES)
                ->where('starts_at', '<', $end)
                ->where('ends_at', '>', $start)
                ->distinct()
                ->count('computer_id');
            if ($occupiedSeats >= self::BUSY_SEAT_CEILING) {
                continue;
            }

            foreach ($computerIds as $computerId) {
                $booking = DB::transaction(function () use ($computerId, $demoUser, $start, $end, $duration, $pricing) {
                    $computer = Computer::with('tariff')->whereKey($computerId)->lockForUpdate()->first();
                    if (!$computer || $computer->status !== 'active' || !$computer->tariff || !$computer->tariff->is_active) {
                        return null;
                    }

                    $overlap = Booking::query()
                        ->where('computer_id', $computer->id)
                        ->whereIn('status', self::BLOCKING_STATUSES)
                        ->where('starts_at', '<', $end)
                        ->where('ends_at', '>', $start)
                        ->exists();

                    if ($overlap) {
                        return null;
                    }

                    $rate = (float) $computer->tariff->price_per_hour;
                    $quote = $pricing->quote($rate, $start, $duration);
                    return Booking::create([
                        'user_id' => $demoUser->id,
                        'computer_id' => $computer->id,
                        'tariff_id' => $computer->tariff->id,
                        'hourly_rate' => $rate,
                        'starts_at' => $start,
                        'ends_at' => $end,
                        'duration_hours' => (int) ceil($duration / 60),
                        'duration_minutes' => $duration,
                        'total_price' => $quote['total_price'],
                        'discount_amount' => $quote['discount_amount'],
                        'day_discount_amount' => $quote['day_discount_amount'],
                        'status' => 'confirmed',
                        'comment' => 'Демонстрационное бронирование.',
                    ]);
                }, 3);

                if ($booking) {
                    $notifications->adminBookingCreated($booking->fresh());
                    $this->info(sprintf(
                        'Created demo reservation for PC-%02d at %s.',
                        $booking->computer->number,
                        $booking->starts_at->format('d.m.Y H:i')
                    ));
                    return self::SUCCESS;
                }
            }
        }

        $this->warn('No free interval was found; no duplicate reservation was created.');
        return self::SUCCESS;
    }

    private function randomStart(): Carbon
    {
        $dayOffset = random_int(0, 6);
        $halfHourSlot = random_int(0, 47);

        return now()->copy()->startOfDay()->addDays($dayOffset)->addMinutes($halfHourSlot * 30);
    }
}
