<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('booking_waitlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('computer_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('status', 20)->default('waiting');
            $table->dateTime('offered_at')->nullable();
            $table->timestamps();
            $table->index(['computer_id', 'starts_at', 'ends_at', 'status'], 'booking_waitlists_schedule_idx');
            $table->index(['user_id', 'status'], 'booking_waitlists_user_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_waitlists');
    }
};
