<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PublicAttendanceController extends Controller
{
    public function show(string $token)
    {
        $link = $this->findLink($token);

        $schedules = DB::table('schedules')
            ->where('submission_id', $link->submission_id)
            ->orderBy('date')
            ->orderBy('time')
            ->get();

        // Pertemuan yang sudah dihadiri praktisi ini: [schedule_id => waktu]
        $attended = DB::table('attendances')
            ->where('submission_practitioner_id', $link->id)
            ->pluck('checked_in_at', 'schedule_id');

        return view('public.attendance', [
            'token' => $token,
            'link' => $link,
            'schedules' => $schedules,
            'attended' => $attended,
            'today' => now()->toDateString(),
        ]);
    }

    public function store(string $token, int $schedule)
    {
        $link = $this->findLink($token);

        // Pertemuan harus milik pengajuan dari link ini
        $meeting = DB::table('schedules')
            ->where('id', $schedule)
            ->where('submission_id', $link->submission_id)
            ->first();

        abort_unless($meeting, 404);

        // Aturan: presensi hanya pada hari pertemuan
        if (Carbon::parse($meeting->date)->toDateString() !== now()->toDateString()) {
            return back()->withErrors([
                'attendance' => 'Presensi hanya dapat diisi pada hari pertemuan.',
            ]);
        }

        // insertOrIgnore: kalau sudah pernah hadir, tidak dicatat dua kali
        DB::table('attendances')->insertOrIgnore([
            'schedule_id' => $meeting->id,
            'submission_practitioner_id' => $link->id,
            'checked_in_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Kehadiran Anda tercatat.');
    }

    /** Mencari praktisi + pengajuan dari token di link. Token salah = 404. */
    private function findLink(string $token): object
    {
        $link = DB::table('submission_practitioner')
            ->join('practitioners', 'practitioners.id', '=', 'submission_practitioner.practitioner_id')
            ->join('submissions', 'submissions.id', '=', 'submission_practitioner.submission_id')
            ->where('submission_practitioner.token', $token)
            // Praktisi kini dapat ditugaskan sebelum Approved; presensi baru aktif setelah disetujui
            ->where('submissions.approval_status', 'approved')
            ->first([
                'submission_practitioner.id',
                'submission_practitioner.submission_id',
                'practitioners.name as practitioner_name',
                'submissions.course_name',
                'submissions.code',
            ]);

        abort_unless($link, 404);

        return $link;
    }
}