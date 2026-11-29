<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDosenSeeder extends Seeder
{
    public function run(): void
    {
        $dosen = DB::table('users')->where('email', 'dosen@pijar.demo')->first();
        $kaprodi = DB::table('users')->where('email', 'kaprodi@pijar.demo')->first();
        $lecturer = DB::table('lecturers')->where('name', 'Dimas Wiratama, M.T.')->first();

        if (! $dosen || ! $kaprodi || ! $lecturer) {
            $this->command->warn('Akun dosen/kaprodi atau data dosen demo belum ada. Jalankan seeder utama dulu.');
            return;
        }

        // Hubungkan akun dosen demo dengan data dosennya
        DB::table('users')->where('id', $dosen->id)->update(['lecturer_id' => $lecturer->id]);

        // Satu pengajuan demo yang sudah disetujui, milik dosen ini
        DB::table('submissions')->updateOrInsert(
            ['code' => 'SUB-DEMO-002'],
            [
                'program_type' => 'PIJAR',
                'course_name' => 'Manajemen Proyek TI',
                'course_code' => 'MPT201',
                'study_program' => 'Business Information System',
                'lecturer_id' => $lecturer->id,
                'credits' => 3,
                'topic' => 'Praktik manajemen proyek di industri',
                'practitioner_competency' => 'Project management',
                'practitioner_qualification' => 'Pengalaman industri minimal 5 tahun',
                'partner_needs' => 'Perusahaan konsultan TI',
                'approval_status' => 'approved',
                'practitioner_status' => 'not_assigned',
                'partner_status' => 'not_assigned',
                'submitted_by' => $kaprodi->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}