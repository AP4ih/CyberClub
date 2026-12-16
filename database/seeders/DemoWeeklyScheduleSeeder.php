<?php

namespace Database\Seeders;

use App\Services\DemoScheduleService;
use Illuminate\Database\Seeder;

class DemoWeeklyScheduleSeeder extends Seeder
{
    /** Safe and repeatable: never deletes bookings, including demo history. */
    public function run(): void
    {
        app(DemoScheduleService::class)->ensureRollingWindow();
    }
}
