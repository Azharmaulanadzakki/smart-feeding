<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feeding_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 20);
            // Snapshot kondisi sebelum & sesudah perubahan, dipakai fitur Undo (Stack/LIFO).
            $table->json('before_state')->nullable();
            $table->json('after_state')->nullable();
            $table->timestamp('created_at')->useCurrent();

            // Riwayat revisi selalu diambil per jadwal, terbaru lebih dulu.
            $table->index(['feeding_schedule_id', 'created_at'], 'revisions_schedule_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_revisions');
    }
};
