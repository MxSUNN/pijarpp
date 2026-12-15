<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Form RPS mini dan jadwal digabung: satu baris RPS = satu pertemuan,
     * dan jadwalnya (apabila tanggal sudah diisi) ditautkan lewat schedule_id.
     * schedule_id kosong berarti tanggal pertemuan belum diisi (masih draf).
     *
     * Dibuat aman dijalankan ulang: kolom dan relasi hanya ditambahkan bila belum ada
     * (MySQL tidak membatalkan perubahan tabel saat migrasi gagal di tengah jalan).
     */
    public function up(): void
    {
        if (!Schema::hasColumn('submission_rps', 'schedule_id')) {
            Schema::table('submission_rps', function (Blueprint $table) {
                $table->unsignedBigInteger('schedule_id')->nullable()->after('meeting_no');
            });
        }

        try {
            Schema::table('submission_rps', function (Blueprint $table) {
                $table->foreign('schedule_id')
                    ->references('id')
                    ->on('schedules')
                    ->nullOnDelete();
            });
        } catch (\Throwable $e) {
            // Relasi sudah ada dari percobaan sebelumnya, tidak perlu dibuat lagi
        }
    }

    public function down(): void
    {
        Schema::table('submission_rps', function (Blueprint $table) {
            $table->dropConstrainedForeignId('schedule_id');
        });
    }
};
