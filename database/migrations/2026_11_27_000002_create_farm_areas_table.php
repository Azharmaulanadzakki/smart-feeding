<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farm_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->timestamps();

            // Area selalu diambil per peternakan dan tidak boleh duplikat dalam satu peternakan.
            $table->unique(['farm_id', 'name'], 'farm_areas_farm_name_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farm_areas');
    }
};
