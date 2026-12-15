<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jejak online akun
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
        });

        // Audit log: alamat IP dan perangkat pelaku
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
        });

        // Riwayat aktivitas akun (login, logout, login gagal, dan setiap aksi simpan/ubah/hapus)
        Schema::create('user_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email', 150)->nullable();       // untuk login gagal / akun yang sudah dihapus
            $table->string('event', 30);                    // login, login_failed, login_locked, logout, action, page_view
            $table->string('description', 500)->nullable();
            $table->string('route', 120)->nullable();
            $table->string('method', 10)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index('event');
        });

        // Satu praktisi berasal dari satu mitra
        Schema::table('practitioners', function (Blueprint $table) {
            $table->foreignId('partner_id')->nullable()->after('institution')
                ->constrained('partners')->nullOnDelete();
        });

        // Isi otomatis dari kecocokan nama institusi praktisi dengan nama mitra
        $partners = DB::table('partners')->get(['id', 'name', 'institution']);

        foreach (DB::table('practitioners')->whereNotNull('institution')->get(['id', 'institution']) as $p) {
            $needle = mb_strtolower(trim($p->institution));

            $match = $partners->first(fn ($m) => mb_strtolower(trim($m->name)) === $needle)
                ?? $partners->first(fn ($m) => $m->institution && mb_strtolower(trim($m->institution)) === $needle);

            if ($match) {
                DB::table('practitioners')->where('id', $p->id)->update(['partner_id' => $match->id]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('practitioners', function (Blueprint $table) {
            $table->dropConstrainedForeignId('partner_id');
        });

        Schema::dropIfExists('user_activity_logs');

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropColumn(['ip_address', 'user_agent']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['last_login_at', 'last_seen_at', 'last_login_ip']);
        });
    }
};
