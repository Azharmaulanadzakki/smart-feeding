<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feeding_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pond_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('label', 60)->nullable();
            $table->time('feed_time');
            $table->decimal('amount_grams', 8, 2);
            // Array hari ISO-8601: 1 = Senin ... 7 = Minggu.
            $table->json('days');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Scheduler mencari jadwal aktif berdasarkan jam (WHERE is_active = 1 AND feed_time <= ?).
            $table->index(['is_active', 'feed_time'], 'schedules_active_time_index');
            // Halaman jadwal per kolam.
            $table->index(['pond_id', 'is_active'], 'schedules_pond_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feeding_schedules');
    }
};
