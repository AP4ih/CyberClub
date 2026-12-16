<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('hourly_rate', 10, 2)->nullable()->after('tariff_id');
        });

        DB::table('bookings')
            ->select('id', 'tariff_id')
            ->whereNull('hourly_rate')
            ->orderBy('id')
            ->chunkById(500, function ($bookings) {
                $prices = DB::table('tariffs')
                    ->whereIn('id', $bookings->pluck('tariff_id')->unique())
                    ->pluck('price_per_hour', 'id');

                foreach ($bookings as $booking) {
                    DB::table('bookings')
                        ->where('id', $booking->id)
                        ->update(['hourly_rate' => $prices[$booking->tariff_id] ?? 0]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('hourly_rate');
        });
    }
};
