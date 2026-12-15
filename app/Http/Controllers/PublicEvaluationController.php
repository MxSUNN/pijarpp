<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesEvaluation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicEvaluationController extends Controller
{
    use HandlesEvaluation;

    public function show(string $token)
    {
        $link = $this->findLink($token);

        return view('public.evaluation', [
            'token' => $token,
            'link' => $link,
            'isOpen' => $this->evaluationIsOpen($link->submission_id),
            'isDone' => $this->alreadySubmitted($link->id),
            'questions' => $this->evaluationQuestions('praktisi'),
        ]);
    }

    public function store(Request $request, string $token)
    {
        $link = $this->findLink($token);

        if ($this->alreadySubmitted($link->id)) {
            return redirect()->route('evaluation.show', $token);
        }

        if (! $this->evaluationIsOpen($link->submission_id)) {
            return back()->withErrors([
                'answers' => 'Evaluasi belum dibuka. Evaluasi dapat diisi mulai hari pertemuan terakhir.',
            ]);
        }

        $answers = $this->validateAnswers($request, $this->evaluationQuestions('praktisi'));

        $this->storeEvaluation([
            'submission_id' => $link->submission_id,
            'audience' => 'praktisi',
            'submission_practitioner_id' => $link->id,
        ], $answers);

        return redirect()->route('evaluation.show', $token)
            ->with('success', 'Terima kasih, evaluasi Anda sudah terkirim.');
    }

    private function alreadySubmitted(int $linkId): bool
    {
        return DB::table('evaluations')
            ->where('submission_practitioner_id', $linkId)
            ->exists();
    }

    /** Mencari praktisi + pengajuan dari token di link. Token salah = 404. */
    private function findLink(string $token): object
    {
        $link = DB::table('submission_practitioner')
            ->join('practitioners', 'practitioners.id', '=', 'submission_practitioner.practitioner_id')
            ->join('submissions', 'submissions.id', '=', 'submission_practitioner.submission_id')
            ->where('submission_practitioner.token', $token)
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