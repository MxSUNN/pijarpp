<?php

namespace App\Http\Controllers\Concerns;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait HandlesEvaluation
{
    /** Evaluasi dibuka mulai hari pertemuan terakhir di jadwal. */
    protected function evaluationIsOpen(int $submissionId): bool
    {
        $last = DB::table('schedules')
            ->where('submission_id', $submissionId)
            ->max('date');

        return $last !== null
            && Carbon::parse($last)->toDateString() <= now()->toDateString();
    }

    protected function evaluationQuestions(string $audience)
    {
        return DB::table('evaluation_questions')
            ->where('audience', $audience)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    /** Memeriksa jawaban form (answers[id_pertanyaan]) dan merapikannya. */
    protected function validateAnswers(Request $request, $questions): array
    {
        $input = (array) $request->input('answers', []);
        $clean = [];

        foreach ($questions as $q) {
            $value = $input[$q->id] ?? null;

            if ($q->type === 'scale') {
                if (! is_numeric($value) || (int) $value < 1 || (int) $value > 5) {
                    throw ValidationException::withMessages([
                        'answers' => 'Semua pertanyaan berskala wajib dijawab (1-5).',
                    ]);
                }

                $clean[$q->id] = ['scale_value' => (int) $value, 'text_value' => null];
            } else {
                $text = trim((string) $value);

                if (mb_strlen($text) > 2000) {
                    throw ValidationException::withMessages([
                        'answers' => 'Komentar maksimal 2000 karakter.',
                    ]);
                }

                $clean[$q->id] = [
                    'scale_value' => null,
                    'text_value' => $text !== '' ? $text : null,
                ];
            }
        }

        return $clean;
    }

    /** Menyimpan satu evaluasi beserta semua jawabannya. */
    protected function storeEvaluation(array $header, array $answers): void
    {
        DB::transaction(function () use ($header, $answers) {
            $id = DB::table('evaluations')->insertGetId($header + [
                'submitted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($answers as $questionId => $a) {
                DB::table('evaluation_answers')->insert([
                    'evaluation_id' => $id,
                    'question_id' => $questionId,
                    'scale_value' => $a['scale_value'],
                    'text_value' => $a['text_value'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }
}