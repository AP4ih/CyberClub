<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('reminder_sent_at')->nullable()->after('bonus_minutes');
            $table->index(['status', 'starts_at', 'reminder_sent_at'], 'bookings_reminder_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_reminder_lookup_idx');
            $table->dropColumn('reminder_sent_at');
        });
    }
};
