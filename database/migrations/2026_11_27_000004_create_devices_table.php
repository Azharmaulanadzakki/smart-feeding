<?php

use App\Enums\DeviceStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pond_id')->constrained()->cascadeOnDelete();
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('device_code', 40)->unique();
            $table->string('name', 100);
            $table->string('model', 60)->default('ESP32-Sim');
            $table->string('firmware_version', 30)->nullable();
            $table->string('status', 20)->default(DeviceStatus::Offline->value);
            $table->boolean('is_simulation')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Daftar perangkat per kolam + filter status dalam satu query.
            $table->index(['pond_id', 'status'], 'devices_pond_status_index');
            // Halaman teknisi: WHERE technician_id = ? ORDER BY name.
            $table->index(['technician_id', 'name'], 'devices_technician_name_index');
            // Monitoring perangkat offline berdasarkan heartbeat terakhir.
            $table->index('last_seen_at', 'devices_last_seen_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
