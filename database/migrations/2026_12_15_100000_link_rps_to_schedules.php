<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Form RPS mini dan jadwal digabung: satu baris RPS = satu pertemuan,
     * dan jadwalnya (kalau tanggal sudah diisi) ditautkan lewat schedule_id.
     * schedule_id kosong berarti tanggal pertemuan belum diisi (masih draf).
     */
    public function up(): void
    {
        Schema::table('submission_rps', function (Blueprint $table) {
            $table->foreignId('schedule_id')
                ->nullable()
                ->after('meeting_no')
                ->constrained('schedules')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('submission_rps', function (Blueprint $table) {
            $table->dropConstrainedForeignId('schedule_id');
        });
    }
};
