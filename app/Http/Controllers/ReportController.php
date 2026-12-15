<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use Illuminate\Http\Request;
use App\Support\DateId;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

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

    /* ------------------------------------------------------------------
     | Ekspor Excel (dapat diedit prodi sebagai rekapan)
     * ------------------------------------------------------------------ */

    /** Ekspor semua kelas yang disetujui pada periode terpilih. */
    public function exportExcel(Request $request)
    {
        $periodId = AcademicPeriod::resolveFilter($request->query('period'));

        $ids = DB::table('submissions')
            ->where('approval_status', 'approved')
            ->when($periodId, fn ($q) => $q->where('academic_period_id', $periodId))
            ->orderBy('study_program')
            ->orderBy('course_name')
            ->pluck('id')
            ->all();

        $label = $periodId ? (AcademicPeriod::labels()[$periodId] ?? 'periode') : 'semua-periode';

        return $this->buildWorkbook($ids, 'Laporan Pelaksanaan Kelas - ' . $label);
    }

    /** Ekspor satu kelas. */
    public function exportShowExcel(int $id)
    {
        $item = DB::table('submissions')->where('id', $id)->first(['id', 'code']);

        abort_unless($item, 404);

        return $this->buildWorkbook([$id], 'Laporan Kelas ' . $item->code);
    }

    private function buildWorkbook(array $ids, string $fileTitle)
    {
        $items = DB::table('submissions')
            ->join('lecturers', 'lecturers.id', '=', 'submissions.lecturer_id')
            ->whereIn('submissions.id', $ids ?: [0])
            ->orderBy('submissions.study_program')
            ->orderBy('submissions.course_name')
            ->get(['submissions.*', 'lecturers.name as lecturer_name']);

        $periodLabels = AcademicPeriod::labels();

        $links = DB::table('submission_practitioner')
            ->join('practitioners', 'practitioners.id', '=', 'submission_practitioner.practitioner_id')
            ->whereIn('submission_practitioner.submission_id', $ids ?: [0])
            ->orderBy('practitioners.name')
            ->get(['submission_practitioner.id', 'submission_practitioner.submission_id', 'practitioners.name', 'practitioners.institution'])
            ->groupBy('submission_id');

        $schedules = DB::table('schedules')
            ->whereIn('submission_id', $ids ?: [0])
            ->orderBy('date')
            ->orderBy('time')
            ->get()
            ->groupBy('submission_id');

        $attendance = DB::table('attendances')
            ->whereIn('schedule_id', $schedules->flatten()->pluck('id')->all() ?: [0])
            ->get()
            ->keyBy(fn ($a) => $a->schedule_id . '-' . $a->submission_practitioner_id);

        $questions = DB::table('evaluation_questions')->orderBy('sort_order')->get()->groupBy('audience');

        $evaluations = DB::table('evaluations')
            ->whereIn('submission_id', $ids ?: [0])
            ->get()
            ->groupBy(fn ($e) => $e->submission_id . '-' . $e->audience);

        $answers = DB::table('evaluation_answers')
            ->whereIn('evaluation_id', DB::table('evaluations')->whereIn('submission_id', $ids ?: [0])->pluck('id')->all() ?: [0])
            ->get()
            ->groupBy('evaluation_id');

        $book = new Spreadsheet();
        $book->getProperties()->setTitle($fileTitle)->setCreator('PIJAR SUAR');

        /* ---------- Sheet 1: Rekap Kelas ---------- */
        $rekap = $book->getActiveSheet();
        $rekap->setTitle('Rekap Kelas');
        $rekap->getTabColor()->setRGB('1F7A4D');

        $this->banner($rekap, 'REKAP PELAKSANAAN KELAS', $fileTitle, 'L');
        $this->header($rekap, 4, [
            'No', 'Kode', 'Mata Kuliah', 'Program Studi', 'Periode', 'Semester',
            'Dosen Pengampu', 'Jumlah Praktisi', 'Pertemuan Terjadwal', 'Pertemuan Terlaksana',
            'Evaluasi Praktisi Terisi', 'Evaluasi Dosen',
        ], '1F7A4D');

        $row = 5;
        $no = 1;

        foreach ($items as $i) {
            $mine = $links->get($i->id, collect());
            $sch = $schedules->get($i->id, collect());

            $held = $sch->filter(fn ($s) => $mine->contains(fn ($l) => $attendance->has($s->id . '-' . $l->id)))->count();
            $praktisiEval = ($evaluations->get($i->id . '-praktisi') ?? collect())->count();
            $dosenEval = ($evaluations->get($i->id . '-dosen') ?? collect())->count();

            $rekap->fromArray([[
                $no++, $i->code, $i->course_name, $i->study_program,
                $periodLabels[$i->academic_period_id ?? 0] ?? '-',
                $i->class_semester ?? '-', $i->lecturer_name,
                $mine->count(), $sch->count(), $held,
                $praktisiEval . ' dari ' . $mine->count(),
                $dosenEval ? 'Sudah' : 'Belum',
            ]], null, 'A' . $row);

            $row++;
        }

        $this->finish($rekap, 4, max($row - 1, 4), 'L', [6 => 34, 3 => 34, 4 => 28, 7 => 28]);

        /* ---------- Sheet 2: Presensi Praktisi ---------- */
        $pres = $book->createSheet();
        $pres->setTitle('Presensi Praktisi');
        $pres->getTabColor()->setRGB('E98A35');

        $this->banner($pres, 'PRESENSI PRAKTISI PER PERTEMUAN', 'Kolom Status dan Waktu Presensi dapat diubah langsung bila ada presensi yang belum terisi.', 'K');
        $this->header($pres, 4, [
            'No', 'Kode Kelas', 'Mata Kuliah', 'Program Studi', 'Pertemuan Ke-', 'Hari dan Tanggal',
            'Jam', 'Praktisi', 'Mitra / Institusi', 'Status Presensi', 'Waktu Presensi',
        ], 'E98A35');

        $row = 5;
        $no = 1;

        foreach ($items as $i) {
            $mine = $links->get($i->id, collect());

            foreach ($schedules->get($i->id, collect())->values() as $idx => $sch) {
                foreach ($mine as $l) {
                    $a = $attendance->get($sch->id . '-' . $l->id);

                    $pres->fromArray([[
                        $no++, $i->code, $i->course_name, $i->study_program,
                        $idx + 1, DateId::full($sch->date), $sch->time, $l->name, $l->institution ?? '-',
                        $a ? 'Hadir' : 'Belum hadir',
                        $a ? DateId::dateTime($a->checked_in_at, false) : '',
                    ]], null, 'A' . $row);

                    $row++;
                }
            }
        }

        $last = max($row - 1, 4);
        $this->finish($pres, 4, $last, 'K', [3 => 34, 4 => 28, 6 => 30, 8 => 28, 9 => 26, 11 => 36]);

        // Pilihan status agar mudah diperbaiki
        for ($r = 5; $r <= $last; $r++) {
            $v = $pres->getCell('J' . $r)->getDataValidation();
            $v->setType(DataValidation::TYPE_LIST)->setAllowBlank(false)->setShowDropDown(true)
                ->setFormula1('"Hadir,Belum hadir,Tidak hadir"');
        }

        $pres->getStyle('J5:K' . $last)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF8EC');

        /* ---------- Sheet 3: Evaluasi ---------- */
        $eval = $book->createSheet();
        $eval->setTitle('Evaluasi');
        $eval->getTabColor()->setRGB('2F6FB0');

        $this->banner($eval, 'REKAP EVALUASI', 'Skala 1 sampai 5. Kolom Rata-rata dan Komentar dapat disesuaikan oleh prodi.', 'I');
        $this->header($eval, 4, [
            'No', 'Kode Kelas', 'Mata Kuliah', 'Program Studi', 'Pengisi', 'Pertanyaan',
            'Jumlah Responden', 'Rata-rata Skor', 'Komentar',
        ], '2F6FB0');

        $row = 5;
        $no = 1;

        foreach ($items as $i) {
            foreach (['praktisi' => 'Praktisi', 'dosen' => 'Dosen'] as $aud => $audLabel) {
                $evs = $evaluations->get($i->id . '-' . $aud, collect());
                $byQuestion = $evs->flatMap(fn ($e) => $answers->get($e->id, collect()))->groupBy('question_id');

                foreach ($questions->get($aud, collect()) as $q) {
                    $a = $byQuestion->get($q->id, collect());

                    $eval->fromArray([[
                        $no++, $i->code, $i->course_name, $i->study_program, $audLabel, $q->question,
                        $evs->count(),
                        ($q->type === 'scale' && $a->count()) ? round($a->avg('scale_value'), 2) : '',
                        $q->type === 'text' ? $a->pluck('text_value')->filter()->implode("\n") : '',
                    ]], null, 'A' . $row);

                    $row++;
                }
            }
        }

        $this->finish($eval, 4, max($row - 1, 4), 'I', [3 => 30, 4 => 26, 6 => 52, 9 => 60]);
        $eval->getStyle('F5:F' . max($row - 1, 5))->getAlignment()->setWrapText(true);
        $eval->getStyle('I5:I' . max($row - 1, 5))->getAlignment()->setWrapText(true);

        $book->setActiveSheetIndex(0);

        $name = preg_replace('/[^A-Za-z0-9 \-_]/', '', $fileTitle) . ' - ' . now()->format('Y-m-d') . '.xlsx';

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function banner($ws, string $title, string $subtitle, string $lastCol): void
    {
        $ws->setCellValue('A1', $title);
        $ws->mergeCells("A1:{$lastCol}1");
        $ws->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '14452E']],
        ]);
        $ws->getRowDimension(1)->setRowHeight(26);

        $ws->setCellValue('A2', $subtitle . '  |  Diekspor: ' . DateId::dateTime(now(), false));
        $ws->mergeCells("A2:{$lastCol}2");
        $ws->getStyle('A2')->applyFromArray(['font' => ['italic' => true, 'color' => ['rgb' => '6B7F74']]]);
    }

    private function header($ws, int $row, array $labels, string $rgb): void
    {
        $ws->fromArray([$labels], null, 'A' . $row);

        $last = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($labels));

        $ws->getStyle("A{$row}:{$last}{$row}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rgb]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $ws->getRowDimension($row)->setRowHeight(32);
    }

    private function finish($ws, int $headerRow, int $lastRow, string $lastCol, array $widths): void
    {
        $count = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($lastCol);

        for ($c = 1; $c <= $count; $c++) {
            $letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            $ws->getColumnDimension($letter)->setWidth($widths[$c] ?? 16);
        }

        $ws->getColumnDimension('A')->setWidth(6);

        $range = "A{$headerRow}:{$lastCol}{$lastRow}";

        $ws->getStyle($range)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D5E0DA']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // Baris selang-seling agar mudah dibaca
        for ($r = $headerRow + 2; $r <= $lastRow; $r += 2) {
            $ws->getStyle("A{$r}:{$lastCol}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F4F8F6');
        }

        $ws->freezePane('A' . ($headerRow + 1));
        $ws->setAutoFilter($range);
        $ws->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
    }
}
