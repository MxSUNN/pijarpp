<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Progress 5 langkah sebuah pengajuan, dihitung dari data yang ada (tidak disimpan):
 *  1. Pengajuan dikirim (kaprodi)
 *  2. Praktisi ditentukan (admin kerma)
 *  3. Pertemuan dan RPS mini selesai (dosen)
 *  4. Disetujui super admin
 *  5. Kelas berjalan dan evaluasi selesai
 *
 * state tiap langkah: done | waiting | locked | revision | rejected
 */
class SubmissionProgress
{
    public const TOTAL = 5;

    /** Progress satu pengajuan (untuk halaman detail). */
    public static function for(object $row): array
    {
        $hasPractitioner = DB::table('submission_practitioner')
            ->where('submission_id', $row->id)
            ->exists();

        $completed = in_array((int) $row->id, SubmissionCompletion::completedIds([$row->id]), true);

        return self::build($row, $hasPractitioner, $completed);
    }

    /** Progress banyak pengajuan sekaligus (untuk tabel). Hasil: [id => progress]. */
    public static function forMany(iterable $rows): array
    {
        $rows = collect($rows);
        $ids = $rows->pluck('id')->map(fn ($id) => (int) $id)->all();

        if (!$ids) {
            return [];
        }

        $withPractitioner = DB::table('submission_practitioner')
            ->whereIn('submission_id', $ids)
            ->distinct()
            ->pluck('submission_id')
            ->flip();

        $completed = array_flip(SubmissionCompletion::completedIds($ids));

        $result = [];

        foreach ($rows as $row) {
            $result[$row->id] = self::build(
                $row,
                isset($withPractitioner[$row->id]),
                isset($completed[$row->id])
            );
        }

        return $result;
    }

    private static function build(object $row, bool $hasPractitioner, bool $completed): array
    {
        $status = (string) $row->approval_status;
        $approved = $status === 'approved';
        $revision = $status === 'revision_required';
        $rejected = $status === 'rejected';
        $finalized = !empty($row->meetings_finalized_at ?? null);

        $steps = [];

        $steps[] = [
            'title' => 'Pengajuan dikirim',
            'desc' => 'Diajukan oleh Kaprodi',
            'state' => 'done',
        ];

        $steps[] = [
            'title' => 'Praktisi ditentukan',
            'desc' => $hasPractitioner
                ? 'Praktisi telah ditugaskan oleh admin kerma'
                : 'Menunggu admin kerma menentukan praktisi',
            'state' => $hasPractitioner ? 'done' : 'waiting',
        ];

        $steps[] = [
            'title' => 'RPS mini & jadwal',
            'desc' => $finalized
                ? 'Dosen telah menyelesaikan RPS mini dan jadwal pertemuan'
                : 'Menunggu dosen menyelesaikan RPS mini dan jadwal pertemuan',
            'state' => $finalized ? 'done' : 'waiting',
        ];

        if ($approved) {
            $steps[] = ['title' => 'Disetujui', 'desc' => 'Disetujui super admin', 'state' => 'done'];
        } elseif ($revision) {
            $steps[] = ['title' => 'Perlu revisi', 'desc' => 'Dikembalikan oleh super admin, silakan lihat catatan keputusan', 'state' => 'revision'];
        } elseif ($rejected) {
            $steps[] = ['title' => 'Ditolak', 'desc' => 'Pengajuan ditolak', 'state' => 'rejected'];
        } else {
            $ready = $hasPractitioner && $finalized;
            $steps[] = [
                'title' => 'Persetujuan super admin',
                'desc' => $ready
                    ? 'Persyaratan lengkap, menunggu keputusan super admin'
                    : 'Belum dapat disetujui karena persyaratan sebelumnya belum lengkap',
                'state' => $ready ? 'waiting' : 'locked',
            ];
        }

        if ($completed) {
            $steps[] = ['title' => 'Kelas & evaluasi', 'desc' => 'Kelas selesai, evaluasi lengkap', 'state' => 'done'];
        } elseif ($approved) {
            $steps[] = ['title' => 'Kelas & evaluasi', 'desc' => 'Kelas sedang berjalan, menunggu presensi dan evaluasi', 'state' => 'waiting'];
        } else {
            $steps[] = ['title' => 'Kelas & evaluasi', 'desc' => 'Dimulai setelah pengajuan disetujui', 'state' => 'locked'];
        }

        // Pemilik tugas tiap langkah (untuk menandai "Tugas Anda" sesuai role)
        $owners = [['kaprodi'], ['admin_kerma'], ['dosen'], ['super_admin', 'admin_pijar_suar'], []];

        foreach ($steps as $i => $step) {
            $steps[$i]['owners'] = $owners[$i] ?? [];
        }

        return [
            'steps' => $steps,
            'done' => collect($steps)->where('state', 'done')->count(),
            'total' => self::TOTAL,
            'flags' => [
                'has_practitioner' => $hasPractitioner,
                'partner_assigned' => ($row->partner_status ?? null) === 'assigned',
                'finalized' => $finalized,
                'status' => $status,
                'completed' => $completed,
            ],
        ];
    }

    /**
     * Status tugas sesuai role yang sedang melihat.
     * Hasil: ['state' => done|wait|idle, 'label' => string, 'hint' => ?string]
     *  - done : tugas role ini sudah selesai
     *  - wait : tugas role ini masih menunggu dikerjakan
     *  - idle : tidak ada tugas yang perlu dikerjakan role ini saat ini
     */
    public static function taskFor(string $role, array $progress): array
    {
        $f = $progress['flags'];
        $rejected = $f['status'] === 'rejected';

        switch ($role) {
            case 'kaprodi':
                if ($f['status'] === 'revision_required') {
                    return ['state' => 'wait', 'label' => 'Perlu revisi dari Anda', 'hint' => 'Periksa catatan keputusan pada detail pengajuan'];
                }

                return ['state' => 'done', 'label' => 'Tugas Anda selesai', 'hint' => 'Pengajuan sudah dikirim'];

            case 'admin_kerma':
                if ($f['has_practitioner']) {
                    return [
                        'state' => 'done',
                        'label' => 'Tugas Anda selesai',
                        'hint' => $f['partner_assigned'] ? 'Praktisi dan mitra sudah ditentukan' : 'Praktisi sudah ditentukan, mitra belum ditentukan',
                    ];
                }

                return $rejected
                    ? ['state' => 'idle', 'label' => 'Pengajuan ditolak', 'hint' => null]
                    : ['state' => 'wait', 'label' => 'Menunggu Anda menentukan praktisi', 'hint' => null];

            case 'dosen':
                if ($f['finalized']) {
                    return ['state' => 'done', 'label' => 'Tugas Anda selesai', 'hint' => 'RPS mini dan jadwal pertemuan sudah diselesaikan'];
                }

                return $rejected
                    ? ['state' => 'idle', 'label' => 'Pengajuan ditolak', 'hint' => null]
                    : ['state' => 'wait', 'label' => 'Menunggu Anda menyusun RPS mini dan jadwal', 'hint' => null];

            case 'super_admin':
            case 'admin_pijar_suar':
                if ($f['status'] === 'approved') {
                    return ['state' => 'done', 'label' => 'Sudah diputuskan: disetujui', 'hint' => null];
                }

                if ($f['status'] === 'revision_required') {
                    return ['state' => 'done', 'label' => 'Sudah diputuskan: perlu revisi', 'hint' => 'Menunggu perbaikan dari kaprodi'];
                }

                if ($rejected) {
                    return ['state' => 'done', 'label' => 'Sudah diputuskan: ditolak', 'hint' => null];
                }

                return ($f['has_practitioner'] && $f['finalized'])
                    ? ['state' => 'wait', 'label' => 'Menunggu keputusan Anda', 'hint' => 'Seluruh syarat sudah lengkap']
                    : ['state' => 'idle', 'label' => 'Belum dapat diputuskan', 'hint' => 'Menunggu kelengkapan praktisi dan jadwal'];
        }

        return ['state' => 'idle', 'label' => '-', 'hint' => null];
    }
}
