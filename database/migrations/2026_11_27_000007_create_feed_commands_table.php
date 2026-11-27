<?php

use App\Enums\FeedCommandStatus;
use App\Enums\FeedSource;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feed_commands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pond_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feeding_schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 20)->default(FeedSource::Manual->value);
            $table->decimal('amount_grams', 8, 2);
            $table->string('status', 20)->default(FeedCommandStatus::Pending->value);
            // Kunci idempotensi untuk mencegah duplikasi perintah akibat double click.
            $table->string('dedupe_key', 64)->nullable()->unique();
            $table->string('error_message')->nullable();
            $table->timestamp('queued_at')->useCurrent();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            // Worker antrean: WHERE status = 'pending' ORDER BY queued_at, id.
            // Index mengikuti urutan WHERE + ORDER BY agar tidak terjadi filesort.
            $table->index(['status', 'queued_at'], 'commands_status_queued_index');
            // Panel antrean per perangkat (device_id, status, created_at) sesuai pola query nyata.
            $table->index(['device_id', 'status', 'created_at'], 'commands_device_status_created_index');
            $table->index(['pond_id', 'created_at'], 'commands_pond_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feed_commands');
    }
};
