<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Локально напоминания работают, когда запущен планировщик: php artisan schedule:work.
        $schedule->command('cyberclub:send-booking-reminders')->everyMinute()->withoutOverlapping();
        $schedule->command('cyberclub:simulate-booking')->cron('*/4 * * * *')->withoutOverlapping(10);
        $schedule->command('cyberclub:seed-weekly-bookings')->weeklyOn(1, '00:10')->withoutOverlapping(30);
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
