<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();

            // Pertemuan yang sudah punya presensi tidak boleh terhapus diam-diam
            $table->foreignId('schedule_id')->constrained()->restrictOnDelete();

            // Kalau praktisi dilepas dari pengajuan, presensinya ikut terhapus
            $table->foreignId('submission_practitioner_id')
                ->constrained('submission_practitioner')
                ->cascadeOnDelete();

            $table->timestamp('checked_in_at');
            $table->timestamps();

            // Satu praktisi hanya bisa tercatat satu kali per pertemuan
            $table->unique(['schedule_id', 'submission_practitioner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
}; 