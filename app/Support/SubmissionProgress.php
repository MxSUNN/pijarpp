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
            'desc' => 'Diajukan oleh kaprodi',
            'state' => 'done',
        ];

        $steps[] = [
            'title' => 'Praktisi ditentukan',
            'desc' => $hasPractitioner
                ? 'Praktisi sudah ditugaskan admin kerma'
                : 'Menunggu admin kerma menentukan praktisi',
            'state' => $hasPractitioner ? 'done' : 'waiting',
        ];

        $steps[] = [
            'title' => 'Pertemuan & RPS mini',
            'desc' => $finalized
                ? 'Dosen sudah menyelesaikan pertemuan'
                : 'Menunggu dosen menyelesaikan pertemuan & RPS mini',
            'state' => $finalized ? 'done' : 'waiting',
        ];

        if ($approved) {
            $steps[] = ['title' => 'Disetujui', 'desc' => 'Disetujui super admin', 'state' => 'done'];
        } elseif ($revision) {
            $steps[] = ['title' => 'Perlu revisi', 'desc' => 'Dikembalikan super admin, lihat catatan keputusan', 'state' => 'revision'];
        } elseif ($rejected) {
            $steps[] = ['title' => 'Ditolak', 'desc' => 'Pengajuan ditolak', 'state' => 'rejected'];
        } else {
            $ready = $hasPractitioner && $finalized;
            $steps[] = [
                'title' => 'Persetujuan super admin',
                'desc' => $ready
                    ? 'Syarat lengkap, menunggu keputusan super admin'
                    : 'Belum bisa disetujui, syarat di atas belum lengkap',
                'state' => $ready ? 'waiting' : 'locked',
            ];
        }

        if ($completed) {
            $steps[] = ['title' => 'Kelas & evaluasi', 'desc' => 'Kelas selesai, evaluasi lengkap', 'state' => 'done'];
        } elseif ($approved) {
            $steps[] = ['title' => 'Kelas & evaluasi', 'desc' => 'Kelas berjalan, menunggu presensi dan evaluasi', 'state' => 'waiting'];
        } else {
            $steps[] = ['title' => 'Kelas & evaluasi', 'desc' => 'Dimulai setelah pengajuan disetujui', 'state' => 'locked'];
        }

        return [
            'steps' => $steps,
            'done' => collect($steps)->where('state', 'done')->count(),
            'total' => self::TOTAL,
        ];
    }
}
