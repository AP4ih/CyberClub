<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\BookingNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendBookingReminders extends Command
{
    protected $signature = 'cyberclub:send-booking-reminders';

    protected $description = 'Создать уведомления о бронированиях, которые начнутся в течение часа';

    public function handle(BookingNotificationService $notifications): int
    {
        $now = now();
        $limit = $now->copy()->addMinutes(60);
        $sent = 0;

        Booking::query()
            ->where('status', 'confirmed')
            ->whereNull('reminder_sent_at')
            ->where('starts_at', '>', $now)
            ->where('starts_at', '<=', $limit)
            ->orderBy('starts_at')
            ->chunkById(100, function ($bookings) use ($notifications, &$sent) {
                foreach ($bookings as $booking) {
                    $shouldSend = DB::transaction(function () use ($booking, $notifications) {
                        $locked = Booking::whereKey($booking->id)->lockForUpdate()->first();
                        if (!$locked || $locked->status !== 'confirmed' || $locked->reminder_sent_at !== null || !$locked->starts_at->gt(now())) {
                            return false;
                        }

                        // Store the reminder flag and database notification in one
                        // transaction so a failed insert does not suppress retries.
                        $locked->update(['reminder_sent_at' => now()]);
                        $notifications->bookingReminder($locked);
                        return true;
                    }, 3);

                    if ($shouldSend) {
                        $sent++;
                    }
                }
            });

        $this->info('Отправлено напоминаний: ' . $sent);
        return self::SUCCESS;
    }
}
