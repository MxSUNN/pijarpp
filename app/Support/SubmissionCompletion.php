<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Status "Selesai" untuk pengajuan. Dihitung otomatis, tidak disimpan:
 *  - pengajuan Approved,
 *  - punya jadwal, dan pertemuan terakhir sudah lewat minimal 2 hari,
 *  - semua praktisi yang ditugaskan sudah mengisi evaluasi,
 *  - dosen sudah mengisi evaluasi
 *    (kedua evaluasi ini yang tercatat di Laporan Kelas).
 */
class SubmissionCompletion
{
    public const DAYS_AFTER_LAST_MEETING = 2;

    /** Dari daftar id pengajuan, kembalikan id yang sudah Selesai. */
    public static function completedIds(iterable $submissionIds): array
    {
        $ids = collect($submissionIds)->map(fn ($id) => (int) $id)->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $approved = DB::table('submissions')
            ->whereIn('id', $ids)
            ->where('approval_status', 'approved')
            ->pluck('id');

        if ($approved->isEmpty()) {
            return [];
        }

        $lastMeeting = DB::table('schedules')
            ->whereIn('submission_id', $approved)
            ->selectRaw('submission_id, MAX(date) as last_date')
            ->groupBy('submission_id')
            ->pluck('last_date', 'submission_id');

        $assigned = DB::table('submission_practitioner')
            ->whereIn('submission_id', $approved)
            ->selectRaw('submission_id, COUNT(*) as total')
            ->groupBy('submission_id')
            ->pluck('total', 'submission_id');

        $practitionerEvals = DB::table('evaluations')
            ->whereIn('submission_id', $approved)
            ->where('audience', 'praktisi')
            ->whereNotNull('submitted_at')
            ->whereNotNull('submission_practitioner_id')
            ->selectRaw('submission_id, COUNT(DISTINCT submission_practitioner_id) as total')
            ->groupBy('submission_id')
            ->pluck('total', 'submission_id');

        $lecturerEvals = DB::table('evaluations')
            ->whereIn('submission_id', $approved)
            ->where('audience', 'dosen')
            ->whereNotNull('submitted_at')
            ->distinct()
            ->pluck('submission_id')
            ->flip();

        // Pertemuan terakhir paling lambat tanggal ini
        $cutoff = now()->subDays(self::DAYS_AFTER_LAST_MEETING)->toDateString();

        return $approved->filter(function ($id) use ($lastMeeting, $assigned, $practitionerEvals, $lecturerEvals, $cutoff) {
            $last = $lastMeeting[$id] ?? null;
            $needed = (int) ($assigned[$id] ?? 0);

            return $last !== null
                && substr((string) $last, 0, 10) <= $cutoff
                && $needed > 0
                && (int) ($practitionerEvals[$id] ?? 0) >= $needed
                && isset($lecturerEvals[$id]);
        })->values()->all();
    }
}
