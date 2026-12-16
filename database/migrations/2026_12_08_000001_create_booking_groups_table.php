<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('booking_groups', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 32)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('actual_ends_at')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->decimal('total_price', 10, 2);
            $table->string('status', 20)->default('confirmed');
            $table->string('comment', 500)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status', 'starts_at'], 'booking_groups_user_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_groups');
    }
};
