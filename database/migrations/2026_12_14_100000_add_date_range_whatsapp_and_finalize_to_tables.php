<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            // Rentang tanggal: estimated_schedule = tanggal mulai, kolom ini = tanggal selesai
            $table->date('estimated_schedule_end')->nullable()->after('estimated_schedule');

            // Diisi saat dosen menekan "Selesai menentukan pertemuan praktisi"
            $table->timestamp('meetings_finalized_at')->nullable()->after('decided_at');
        });

        Schema::table('practitioners', function (Blueprint $table) {
            // Nomor WhatsApp dalam format internasional tanpa tanda + (contoh: 6281234567890)
            $table->string('whatsapp', 20)->nullable()->after('contact');
        });

        // Pengajuan lama yang hanya punya satu tanggal: tanggal selesai = tanggal mulai
        DB::table('submissions')
            ->whereNotNull('estimated_schedule')
            ->update(['estimated_schedule_end' => DB::raw('estimated_schedule')]);

        // Pengajuan lama yang sudah Approved dianggap pertemuannya sudah final
        DB::table('submissions')
            ->where('approval_status', 'approved')
            ->update(['meetings_finalized_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('practitioners', function (Blueprint $table) {
            $table->dropColumn('whatsapp');
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn(['estimated_schedule_end', 'meetings_finalized_at']);
        });
    }
};
