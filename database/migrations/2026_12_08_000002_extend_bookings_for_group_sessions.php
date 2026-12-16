<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('booking_group_id')->nullable()->after('id')->constrained('booking_groups')->nullOnDelete();
            $table->unsignedSmallInteger('duration_minutes')->nullable()->after('duration_hours');
            $table->dateTime('actual_ends_at')->nullable()->after('ends_at');
            $table->index(['booking_group_id', 'status'], 'bookings_group_status_idx');
        });

        DB::table('bookings')->whereNull('duration_minutes')->update([
            'duration_minutes' => DB::raw('duration_hours * 60'),
        ]);
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_group_status_idx');
            $table->dropConstrainedForeignId('booking_group_id');
            $table->dropColumn(['duration_minutes', 'actual_ends_at']);
        });
    }
};
