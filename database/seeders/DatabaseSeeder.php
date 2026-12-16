<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB, Hash};

class DatabaseSeeder extends Seeder
{
    /**
     * Seeder ini aman dijalankan berulang kali.
     * Data hanya dibuat kalau belum ada, dan data yang sudah ada (misalnya
     * hasil edit lewat portal) tidak ditimpa.
     */
    public function run(): void
    {
        $now = now();

        /* ------------------------------------------------------------
         | Dosen
         * ------------------------------------------------------------ */

        $lecturers = [
            [
                'name' => 'Dr. Rina Kusuma',
                'study_program' => 'Business Information System',
                'institution' => 'Universitas Nusantara',
                'contact' => 'rina@example.test',
            ],
            [
                'name' => 'Dimas Wiratama, M.T.',
                'study_program' => 'Manajemen',
                'institution' => 'Universitas Nusantara',
                'contact' => 'dimas@example.test',
            ],
            [
                'name' => 'Dr. Ladesh Kotno',
                'study_program' => 'Informatic',
                'institution' => 'Universitas Nusantara',
                'contact' => 'ladesh@example.test',
            ],
        ];

        foreach ($lecturers as $lecturer) {
            $this->insertIfMissing('lecturers', ['contact' => $lecturer['contact']], $lecturer + [
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Ambil ID dosen secara dinamis (utamakan yang aktif dan id terkecil)
        $rinaId = $this->lecturerId('rina@example.test');
        $dimasId = $this->lecturerId('dimas@example.test');
        $ladeshId = $this->lecturerId('ladesh@example.test');

        /* ------------------------------------------------------------
         | Akun pengguna demo
         * ------------------------------------------------------------ */

        $users = [
            ['Raka Adiputra', 'superadmin@pijar.demo', 'super_admin', null, null],
            ['Aulia Prameswari', 'admin@pijar.demo', 'admin_pijar_suar', null, null],
            ['Nadia Mahendra', 'kerma@pijar.demo', 'admin_kerma', null, null],
            ['Dr. Rina Kusuma', 'kaprodi@pijar.demo', 'kaprodi', 'Business Information System', $rinaId],
            ['Dimas Wiratama, M.T.', 'dosen@pijar.demo', 'dosen', 'Manajemen', $dimasId],
            ['Dr. Ladesh Kotno', 'kaprodi1@pijar.demo', 'kaprodi', 'Informatic', $ladeshId],
        ];

        foreach ($users as $u) {
            // Akun yang sudah ada tidak ditimpa, jadi password dan status
            // hasil perubahan lewat portal tetap aman.
            $this->insertIfMissing('users', ['email' => $u[1]], [
                'name' => $u[0],
                'password' => Hash::make('Demo123!'),
                'role' => $u[2],
                'study_program' => $u[3],
                'lecturer_id' => $u[4],
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        /* ------------------------------------------------------------
         | Praktisi dan mitra
         * ------------------------------------------------------------ */

        $this->insertIfMissing('practitioners', ['contact' => 'bima@example.test'], [
            'name' => 'Bima Santoso',
            'institution' => 'Nusantara Tech',
            'position' => 'Head of Data',
            'competencies' => 'Data Analytics, Business Intelligence',
            'qualification' => '12 tahun pengalaman industri',
            'expertise' => 'Teknologi Informasi',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->insertIfMissing('partners', ['name' => 'Nusantara Tech'], [
            'industry' => 'Teknologi',
            'institution' => 'Nusantara Tech',
            'contact_name' => 'Bima Santoso',
            'contact' => 'partnership@example.test',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        /* ------------------------------------------------------------
         | Contoh pengajuan dan jadwal
         * ------------------------------------------------------------ */

        $rinaUserId = DB::table('users')
            ->where('email', 'kaprodi@pijar.demo')
            ->value('id');

        $this->insertIfMissing('submissions', ['code' => 'COURSES-DEMO-001'], [
            'program_type' => 'SUAR',
            'course_name' => 'Business Intelligence',
            'course_code' => 'BIS301',
            'study_program' => 'Business Information System',
            'lecturer_id' => $rinaId,
            'credits' => 3,
            'topic' => 'Implementasi dashboard analitik',
            'practitioner_competency' => 'Data analytics',
            'practitioner_qualification' => 'Pengalaman industri minimal 5 tahun',
            'partner_needs' => 'Perusahaan teknologi',
            'approval_status' => 'approved',
            'practitioner_status' => 'not_assigned',
            'partner_status' => 'not_assigned',
            'submitted_by' => $rinaUserId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $submissionId = DB::table('submissions')
            ->where('code', 'COURSES-DEMO-001')
            ->value('id');

        // Jadwal dikenali lewat submission_id (tanggalnya berubah tiap seeder jalan)
        $this->insertIfMissing('schedules', ['submission_id' => $submissionId], [
            'course_name' => 'Business Intelligence',
            'study_program' => 'Business Information System',
            'date' => now()->addDays(7)->toDateString(),
            'time' => '09:00–11:30',
            'location' => 'Ruang Kolaborasi 3',
            'is_published' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        /* ------------------------------------------------------------
         | Dokumen panduan
         * ------------------------------------------------------------ */

        $this->insertIfMissing('documents', ['title' => 'Panduan Program PIJAR–SUAR'], [
            'category' => 'Panduan Akademik',
            'drive_url' => 'https://drive.google.com/file/d/1eLfUELahUJG19Sx3Gqj48Ksy3Hz-isNW/view?usp=sharing',
            'description' => 'Panduan referensi program.',
            'created_at' => $now,
            'updated_at' => $now,   
        ]);

        // Jalankan CourseSeeder untuk memasukkan data mata kuliah
        $this->call([
            CourseSeeder::class,
        ]);
    }

    /**
     * Tambah baris hanya kalau belum ada baris dengan kondisi $where.
     * Baris yang sudah ada tidak diubah.
     */
    private function insertIfMissing(string $table, array $where, array $values): void
    {
        if (DB::table($table)->where($where)->exists()) {
            return;
        }

        DB::table($table)->insert($where + $values);
    }

    /**
     * ID dosen berdasarkan kontak. Kalau ada data ganda, pilih yang aktif
     * dan berid terkecil.
     */
    private function lecturerId(string $contact): ?int
    {
        $id = DB::table('lecturers')
            ->where('contact', $contact)
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->value('id');

        return $id ? (int) $id : null;
    }
}
