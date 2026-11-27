<?php

use App\Enums\PondStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ponds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farm_area_id')->nullable()->constrained('farm_areas')->nullOnDelete();
            $table->string('code', 30);
            $table->string('name', 100);
            $table->unsignedInteger('fish_count')->default(0);
            $table->unsignedInteger('capacity')->default(0);
            $table->string('location_note', 150)->nullable();
            $table->string('status', 20)->default(PondStatus::Active->value);
            $table->timestamps();
            $table->softDeletes();

            // Kode kolam unik per peternakan, bukan global.
            $table->unique(['farm_id', 'code'], 'ponds_farm_code_unique');
            // Halaman daftar kolam: WHERE farm_id = ? AND name LIKE 'x%' ORDER BY name.
            $table->index(['farm_id', 'name'], 'ponds_farm_name_index');
            // Filter status pada dashboard dan daftar kolam.
            $table->index(['farm_id', 'status'], 'ponds_farm_status_index');
            $table->index('farm_area_id', 'ponds_area_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ponds');
    }
};
