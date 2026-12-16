<?php

namespace App\Console\Commands;

use App\Services\DemoScheduleService;
use Illuminate\Console\Command;

class SeedWeeklyDemoBookings extends Command
{
    protected $signature = 'cyberclub:seed-weekly-bookings';

    protected $description = 'Ensure the next seven days have daytime and evening demo bookings';

    public function handle(DemoScheduleService $schedule): int
    {
        $schedule->ensureRollingWindow();
        $this->info('Weekly demo bookings ensured for the next seven days.');

        return self::SUCCESS;
    }
}
