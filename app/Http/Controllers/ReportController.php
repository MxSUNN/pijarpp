<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        // Bawaan: periode yang sedang aktif ("all" = semua periode)
        $periodId = AcademicPeriod::resolveFilter($request->query('period'));

        $items = DB::table('submissions')
            ->join('lecturers', 'lecturers.id', '=', 'submissions.lecturer_id')
            ->where('submissions.approval_status', 'approved')
            ->when($periodId, fn ($q) => $q->where('submissions.academic_period_id', $periodId))
            ->orderByDesc('submissions.created_at')
            ->get([
                'submissions.id',
                'submissions.code',
                'submissions.course_name',
                'submissions.study_program',
                'submissions.academic_period_id',
                'submissions.class_semester',
                'lecturers.name as lecturer_name',
            ]);

        $ids = $items->pluck('id');

        $practitioners = DB::table('submission_practitioner')
            ->whereIn('submission_id', $ids)
            ->selectRaw('submission_id, count(*) as total')
            ->groupBy('submission_id')
            ->pluck('total', 'submission_id');

        $meetings = DB::table('schedules')
            ->whereIn('submission_id', $ids)
            ->selectRaw('submission_id, count(*) as total')
            ->groupBy('submission_id')
            ->pluck('total', 'submission_id');

        // Pertemuan terlaksana = punya minimal satu presensi hadir
        $held = DB::table('attendances')
            ->join('schedules', 'schedules.id', '=', 'attendances.schedule_id')
            ->whereIn('schedules.submission_id', $ids)
            ->selectRaw('schedules.submission_id as submission_id, count(distinct attendances.schedule_id) as total')
            ->groupBy('schedules.submission_id')
            ->pluck('total', 'submission_id');

        $practitionerEvals = DB::table('evaluations')
            ->where('audience', 'praktisi')
            ->whereIn('submission_id', $ids)
            ->selectRaw('submission_id, count(*) as total')
            ->groupBy('submission_id')
            ->pluck('total', 'submission_id');

        $dosenEvals = DB::table('evaluations')
            ->where('audience', 'dosen')
            ->whereIn('submission_id', $ids)
            ->pluck('submission_id')
            ->all();

        $periods = AcademicPeriod::options();

        return view('portal.reports.index', compact(
            'items', 'practitioners', 'meetings', 'held', 'practitionerEvals', 'dosenEvals',
            'periods', 'periodId'
        ));
    }

    public function show(int $id)
    {
        $item = DB::table('submissions')
            ->join('lecturers', 'lecturers.id', '=', 'submissions.lecturer_id')
            ->where('submissions.id', $id)
            ->first(['submissions.*', 'lecturers.name as lecturer_name']);

        abort_unless($item, 404);

        $practitioners = DB::table('submission_practitioner')
            ->join('practitioners', 'practitioners.id', '=', 'submission_practitioner.practitioner_id')
            ->where('submission_practitioner.submission_id', $id)
            ->orderBy('practitioners.name')
            ->get(['practitioners.name']);

        $schedules = DB::table('schedules')
            ->where('submission_id', $id)
            ->orderBy('date')
            ->orderBy('time')
            ->get();

        // Praktisi yang hadir, dikelompokkan per pertemuan
        $attendanceBySchedule = DB::table('attendances')
            ->join('submission_practitioner', 'submission_practitioner.id', '=', 'attendances.submission_practitioner_id')
            ->join('practitioners', 'practitioners.id', '=', 'submission_practitioner.practitioner_id')
            ->whereIn('attendances.schedule_id', $schedules->pluck('id'))
            ->orderBy('attendances.checked_in_at')
            ->get(['attendances.schedule_id', 'practitioners.name', 'attendances.checked_in_at'])
            ->groupBy('schedule_id');

        $held = $schedules->filter(fn ($s) => $attendanceBySchedule->has($s->id))->count();

        // Rekap evaluasi per kelompok pengisi
        $recap = [];

        foreach (['praktisi', 'dosen'] as $audience) {
            $questions = DB::table('evaluation_questions')
                ->where('audience', $audience)
                ->orderBy('sort_order')
                ->get();

            $evaluationIds = DB::table('evaluations')
                ->where('submission_id', $id)
                ->where('audience', $audience)
                ->pluck('id');

            $answers = DB::table('evaluation_answers')
                ->whereIn('evaluation_id', $evaluationIds)
                ->get()
                ->groupBy('question_id');

            $recap[$audience] = [
                'count' => $evaluationIds->count(),
                'rows' => $questions->map(function ($q) use ($answers) {
                    $a = $answers->get($q->id, collect());

                    return [
                        'question' => $q->question,
                        'type' => $q->type,
                        'average' => ($q->type === 'scale' && $a->count())
                            ? round($a->avg('scale_value'), 2)
                            : null,
                        'comments' => $q->type === 'text'
                            ? $a->pluck('text_value')->filter()->values()
                            : collect(),
                    ];
                }),
            ];
        }

        return view('portal.reports.show', compact(
            'item', 'practitioners', 'schedules', 'attendanceBySchedule', 'held', 'recap'
        ));
    }
}