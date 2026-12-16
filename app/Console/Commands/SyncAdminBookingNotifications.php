<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\BookingNotificationService;
use Illuminate\Console\Command;

class SyncAdminBookingNotifications extends Command
{
    protected $signature = 'cyberclub:sync-admin-booking-notifications';
    protected $description = 'Create missing admin notifications for active reservations in the current booking week';

    public function handle(BookingNotificationService $notifications): int
    {
        $weekStart = now()->startOfDay();
        $weekEnd = $weekStart->copy()->addDays(7);
        $bookings = Booking::query()
            ->with(['user', 'computer'])
            ->whereIn('status', ['confirmed', 'in_progress'])
            ->where('starts_at', '>=', $weekStart)
            ->where('starts_at', '<', $weekEnd)
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->get();

        $createdNotifications = 0;
        foreach ($bookings as $booking) {
            $createdNotifications += $notifications->ensureAdminBookingNotification($booking);
        }

        $this->info(sprintf(
            'Checked %d active reservations; created %d missing admin notifications.',
            $bookings->count(),
            $createdNotifications
        ));

        return self::SUCCESS;
    }
}
