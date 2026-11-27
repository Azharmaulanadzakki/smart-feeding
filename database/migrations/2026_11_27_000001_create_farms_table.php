<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->string('address')->nullable();
            $table->string('village', 80)->nullable();
            $table->string('district', 80)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('province', 80)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Daftar peternakan selalu difilter milik user lalu diurutkan berdasarkan nama.
            $table->index(['owner_id', 'name'], 'farms_owner_name_index');
            // Pencarian prefix nama peternakan pada halaman admin.
            $table->index('name', 'farms_name_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farms');
    }
};
