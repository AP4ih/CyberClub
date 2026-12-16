<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('computer_id')->constrained()->restrictOnDelete();
            $table->foreignId('tariff_id')->constrained()->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedTinyInteger('duration_hours');
            $table->decimal('total_price', 10, 2);
            $table->string('status', 20)->default('confirmed');
            $table->string('comment', 500)->nullable();
            $table->timestamps();
            $table->index(['computer_id', 'starts_at', 'ends_at', 'status'], 'bookings_schedule_idx');
        });
    }

    public function down(): void { Schema::dropIfExists('bookings'); }
};
