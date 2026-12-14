<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Isi kolom Kaprodi di Program Studi dari akun Kaprodi aktif (hanya yang masih kosong). */
    public function up(): void
    {
        foreach (DB::table('study_programs')->whereNull('head_name')->orWhere('head_name', '')->get() as $p) {
            $name = DB::table('users')
                ->where('role', 'kaprodi')
                ->where('is_active', true)
                ->whereRaw('LOWER(study_program) = ?', [mb_strtolower($p->name)])
                ->orderBy('name')
                ->value('name');

            if ($name) {
                DB::table('study_programs')->where('id', $p->id)->update([
                    'head_name' => $name,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Data hasil isi otomatis tidak dikembalikan.
    }
};
