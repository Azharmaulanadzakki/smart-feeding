<?php

use App\Enums\FeedingStatus;
use App\Enums\FeedSource;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feeding_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pond_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('feeding_schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('feed_command_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 20)->default(FeedSource::Manual->value);
            $table->decimal('amount_grams', 8, 2);
            $table->string('status', 20)->default(FeedingStatus::Success->value);
            $table->timestamp('fed_at');
            $table->string('notes')->nullable();
            $table->timestamps();

            // Riwayat per kolam diurutkan waktu (query paling sering).
            $table->index(['pond_id', 'fed_at'], 'logs_pond_fed_index');
            // Filter status + rentang tanggal pada laporan.
            $table->index(['status', 'fed_at'], 'logs_status_fed_index');
            $table->index(['device_id', 'fed_at'], 'logs_device_fed_index');
            $table->index('fed_at', 'logs_fed_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feeding_logs');
    }
};
