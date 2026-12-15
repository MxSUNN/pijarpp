<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesEvaluation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DosenEvaluationController extends Controller
{
    use HandlesEvaluation;

    public function show(Request $request, int $id)
    {
        $submission = $this->ownSubmission($request, $id);

        return view('portal.evaluation', [
            'item' => $submission,
            'isOpen' => $this->evaluationIsOpen($id),
            'isDone' => $this->alreadySubmitted($request, $id),
            'questions' => $this->evaluationQuestions('dosen'),
        ]);
    }

    public function store(Request $request, int $id)
    {
        $this->ownSubmission($request, $id);

        if ($this->alreadySubmitted($request, $id)) {
            return redirect()->route('portal.submissions.evaluation.show', $id);
        }

        if (! $this->evaluationIsOpen($id)) {
            return back()->withErrors([
                'answers' => 'Evaluasi belum dibuka. Evaluasi dapat diisi mulai hari pertemuan terakhir.',
            ]);
        }

        $answers = $this->validateAnswers($request, $this->evaluationQuestions('dosen'));

        $this->storeEvaluation([
            'submission_id' => $id,
            'audience' => 'dosen',
            'user_id' => $request->user()->id,
        ], $answers);

            return redirect()->route('portal.submissions.evaluation.show', $id)
            ->with('success', 'Terima kasih, evaluasi Anda sudah terkirim.');
    }

    /** Dosen hanya boleh membuka pengajuan yang ia ampu. */
    private function ownSubmission(Request $request, int $id): object
    {
        $submission = DB::table('submissions')
            ->where('id', $id)
            ->where('lecturer_id', $request->user()->lecturer_id)
            ->first();

        abort_unless($submission, 404);

        return $submission;
    }

    private function alreadySubmitted(Request $request, int $id): bool
    {
        return DB::table('evaluations')
            ->where('submission_id', $id)
            ->where('user_id', $request->user()->id)
            ->exists();
    }
} 