<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Concerns\ScopesByRole;
use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

abstract class BaseDashboardController extends Controller
{
    use ScopesByRole;

    /** Label Indonesia untuk approval_status */
    protected const STATUS_LABELS = [
        'submitted'         => 'Diajukan',
        'under_review'      => 'Ditinjau',
        'revision_required' => 'Perlu revisi',
        'rejected'          => 'Ditolak',
        'approved'          => 'Disetujui',
    ];

    protected function baseData(Request $request): array
    {
        $query = $this->submissionsQuery($request);

        return [
            'submissions' => (clone $query)->latest()->limit(5)->get(),
            'stats' => [
                'Pengajuan'    => (clone $query)->count(),
                'Disetujui'    => (clone $query)->where('approval_status', 'approved')->count(),
                'Perlu revisi' => (clone $query)->where('approval_status', 'revision_required')->count(),
                'Jadwal'       => DB::table('schedules')->count(),
            ],
        ];
    }

    /** Query pengajuan yang sudah dibatasi sesuai role user. */
    protected function submissionsQuery(Request $request): Builder
    {
        return $this->scopedByRole(DB::table('submissions'), $request);
    }

    /* ------------------------------------------------------------------
     | Data grafik. Setiap method mengembalikan
     | ['title' => ..., 'labels' => [...], 'data' => [...]]
     * ------------------------------------------------------------------ */

    /** Jumlah pengajuan per approval_status (urutan alur proses). */
    protected function statusChart(Builder $query, string $title = 'Pengajuan berdasarkan Status'): array
    {
        $counts = (clone $query)
            ->selectRaw('approval_status, COUNT(*) as total')
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');

        $labels = [];
        $data = [];

        foreach (self::STATUS_LABELS as $key => $label) {
            if (($counts[$key] ?? 0) > 0) {
                $labels[] = $label;
                $data[] = (int) $counts[$key];
            }
        }

        return compact('title', 'labels', 'data');
    }

    /** Jumlah pengajuan per kolom teks, misalnya study_program atau program_type. */
    protected function groupedChart(Builder $query, string $column, string $title, string $empty = '-'): array
    {
        $rows = (clone $query)
            ->selectRaw("$column as label, COUNT(*) as total")
            ->groupBy($column)
            ->orderByDesc('total')
            ->get();

        return [
            'title'  => $title,
            'labels' => $rows->map(fn ($r) => $r->label ?: $empty)->all(),
            'data'   => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    /** Jumlah pengajuan per dosen. */
    protected function lecturerChart(Builder $query, string $title = 'Pengajuan per Dosen'): array
    {
        // Tanpa join: filter role memakai kolom "study_program" yang juga ada di tabel lecturers.
        $counts = (clone $query)
            ->selectRaw('lecturer_id, COUNT(*) as total')
            ->groupBy('lecturer_id')
            ->orderByDesc('total')
            ->pluck('total', 'lecturer_id');

        $names = DB::table('lecturers')->whereIn('id', $counts->keys())->pluck('name', 'id');

        return [
            'title'  => $title,
            'labels' => $counts->keys()->map(fn ($id) => $names[$id] ?? 'Tanpa dosen')->all(),
            'data'   => $counts->values()->map(fn ($v) => (int) $v)->all(),
        ];
    }

    /** Jumlah pengajuan per bulan, beberapa bulan terakhir (bulan kosong tetap tampil). */
    protected function monthlyChart(Builder $query, int $months = 6, string $title = 'Pengajuan per Bulan'): array
    {
        $start = Carbon::now()->startOfMonth()->subMonths($months - 1);

        $counts = (clone $query)
            ->where('created_at', '>=', $start)
            ->pluck('created_at')
            ->countBy(fn ($date) => Carbon::parse($date)->format('Y-m'));

        $labels = [];
        $data = [];

        for ($i = 0; $i < $months; $i++) {
            $month = $start->copy()->addMonths($i);
            $labels[] = $month->locale('id')->translatedFormat('M Y');
            $data[] = (int) ($counts[$month->format('Y-m')] ?? 0);
        }

        return compact('title', 'labels', 'data');
    }
}
