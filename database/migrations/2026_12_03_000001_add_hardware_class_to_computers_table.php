<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('computers', function (Blueprint $table) {
            $table->foreignId('tariff_id')->nullable()->after('id')->constrained('tariffs')->nullOnDelete();
            $table->string('monitor', 80)->nullable()->after('ram');
        });
    }

    public function down(): void
    {
        Schema::table('computers', function (Blueprint $table) {
            $table->dropForeign(['tariff_id']);
            $table->dropColumn(['tariff_id', 'monitor']);
        });
    }
};
