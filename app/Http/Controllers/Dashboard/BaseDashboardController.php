<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Concerns\ScopesByRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

abstract class BaseDashboardController extends Controller
{
    use ScopesByRole;

    /** Label Indonesia untuk approval_status (urutan alur proses). */
    protected const STATUS_LABELS = [
        'submitted'         => 'Diajukan',
        'under_review'      => 'Ditinjau',
        'revision_required' => 'Perlu revisi',
        'rejected'          => 'Ditolak',
        'approved'          => 'Disetujui',
    ];

    /** Label Indonesia untuk partner_status. */
    protected const PARTNER_LABELS = [
        'not_assigned' => 'Belum ada mitra',
        'assigned'     => 'Sudah ada mitra',
    ];

    protected function baseData(Request $request): array
    {
        $query = $this->submissionsQuery($request);
        $periodId = AcademicPeriod::resolveFilter($request->query('period'));

        return [
            'submissions' => (clone $query)->latest()->limit(5)->get(),
            'stats' => [
                'Pengajuan'    => (clone $query)->count(),
                'Disetujui'    => (clone $query)->where('approval_status', 'approved')->count(),
                'Perlu revisi' => (clone $query)->where('approval_status', 'revision_required')->count(),
                'Jadwal'       => DB::table('schedules')
                    ->join('submissions', 'submissions.id', '=', 'schedules.submission_id')
                    ->where('submissions.approval_status', 'approved')
                    ->when($periodId, fn ($q) => $q->where('submissions.academic_period_id', $periodId))
                    ->count(),
            ],
        ];
    }

    /**
     * Query pengajuan yang sudah dibatasi sesuai role user dan periode terpilih
     * (bawaan: periode aktif; ?period=all untuk semua periode).
     */
    protected function submissionsQuery(Request $request): Builder
    {
        $query = $this->scopedByRole(DB::table('submissions'), $request);

        $periodId = AcademicPeriod::resolveFilter($request->query('period'));

        if ($periodId) {
            $query->where('academic_period_id', $periodId);
        }

        return $query;
    }

    /* ------------------------------------------------------------------
     | Data grafik. Setiap method mengembalikan
     |   ['title', 'labels', 'data' (total per label), 'keys' (pie)]
     | Bar chart juga punya 'series': satu tumpukan per status, supaya
     | isi batang sama persis dengan pie chart (mis. "Perlu revisi" oranye).
     * ------------------------------------------------------------------ */

    /** PIE: jumlah pengajuan per approval_status. */
    protected function statusChart(Builder $query, string $title = 'Pengajuan berdasarkan Status'): array
    {
        $counts = (clone $query)
            ->selectRaw('approval_status, COUNT(*) as total')
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');

        $labels = $data = $keys = [];

        foreach (self::STATUS_LABELS as $key => $label) {
            $total = (int) ($counts[$key] ?? 0);

            // "Perlu revisi" selalu tampil (walau 0); status lain hanya jika ada datanya.
            if ($total > 0 || $key === 'revision_required') {
                $labels[] = "$label ($total)";
                $data[] = $total;
                $keys[] = $key;
            }
        }

        return compact('title', 'labels', 'data', 'keys');
    }

    /** PIE: jumlah pengajuan per partner_status. */
    protected function partnerChart(Builder $query, string $title): array
    {
        $counts = (clone $query)
            ->selectRaw('partner_status, COUNT(*) as total')
            ->groupBy('partner_status')
            ->pluck('total', 'partner_status');

        $labels = $data = $keys = [];

        foreach (self::PARTNER_LABELS as $key => $label) {
            $total = (int) ($counts[$key] ?? 0);
            $labels[] = "$label ($total)";
            $data[] = $total;
            $keys[] = $key;
        }

        return compact('title', 'labels', 'data', 'keys');
    }

    /** BAR: pengajuan per kolom teks (mis. study_program), ditumpuk per status. */
    protected function groupedChart(
        Builder $query,
        string $column,
        string $title,
        string $empty = '-',
        string $stackBy = 'approval_status',
        array $stackLabels = self::STATUS_LABELS,
    ): array {
        $rows = (clone $query)
            ->selectRaw("$column as grp, $stackBy as stk, COUNT(*) as total")
            ->groupBy($column, $stackBy)
            ->get();

        $groups = $this->groupsByTotal($rows)->mapWithKeys(fn ($g) => [$g => $g ?: $empty]);

        return ['title' => $title] + $this->stacked($rows, $groups, $stackLabels);
    }

    /** BAR: pengajuan per dosen, ditumpuk per status. */
    protected function lecturerChart(Builder $query, string $title = 'Pengajuan per Dosen'): array
    {
        // Tanpa join: filter role memakai kolom "study_program" yang juga ada di tabel lecturers.
        $rows = (clone $query)
            ->selectRaw('lecturer_id as grp, approval_status as stk, COUNT(*) as total')
            ->groupBy('lecturer_id', 'approval_status')
            ->get();

        $ids = $this->groupsByTotal($rows);
        $names = DB::table('lecturers')->whereIn('id', $ids)->pluck('name', 'id');
        $groups = $ids->mapWithKeys(fn ($id) => [$id => $names[$id] ?? 'Tanpa dosen']);

        return ['title' => $title] + $this->stacked($rows, $groups, self::STATUS_LABELS);
    }

    /** BAR: pengajuan per bulan (bulan kosong tetap tampil), ditumpuk per status. */
    protected function monthlyChart(Builder $query, int $months = 6, string $title = 'Pengajuan per Bulan'): array
    {
        $start = Carbon::now()->startOfMonth()->subMonths($months - 1);

        $rows = (clone $query)
            ->where('created_at', '>=', $start)
            ->get(['created_at', 'approval_status'])
            ->groupBy(fn ($r) => Carbon::parse($r->created_at)->format('Y-m') . '|' . $r->approval_status)
            ->map(function ($items, $key) {
                [$grp, $stk] = explode('|', $key, 2);

                return (object) ['grp' => $grp, 'stk' => $stk, 'total' => $items->count()];
            })
            ->values();

        $groups = collect(range(0, $months - 1))->mapWithKeys(function ($i) use ($start) {
            $month = $start->copy()->addMonths($i);

            return [$month->format('Y-m') => $month->locale('id')->translatedFormat('M Y')];
        });

        return ['title' => $title] + $this->stacked($rows, $groups, self::STATUS_LABELS);
    }

    /** Urutkan grup dari total terbanyak. */
    private function groupsByTotal(Collection $rows): Collection
    {
        return $rows->groupBy('grp')
            ->map(fn ($items) => $items->sum('total'))
            ->sortDesc()
            ->keys();
    }

    /**
     * Ubah baris (grp, stk, total) menjadi data bar chart bertumpuk.
     *
     * @param  Collection  $groups  key grup => label sumbu X (urutan tampil)
     */
    private function stacked(Collection $rows, Collection $groups, array $stackLabels): array
    {
        $count = fn ($grp, $stk) => (int) $rows
            ->filter(fn ($r) => (string) $r->grp === (string) $grp && $r->stk === $stk)
            ->sum('total');

        $series = [];

        foreach ($stackLabels as $key => $label) {
            $data = $groups->keys()->map(fn ($grp) => $count($grp, $key))->all();

            // Hanya status yang benar-benar ada datanya, kecuali "Perlu revisi" yang selalu ikut.
            if (array_sum($data) > 0 || $key === 'revision_required') {
                $series[] = ['key' => $key, 'label' => $label, 'data' => $data];
            }
        }

        return [
            'labels' => $groups->values()->all(),
            'data'   => $groups->keys()->map(
                fn ($grp) => (int) $rows->filter(fn ($r) => (string) $r->grp === (string) $grp)->sum('total')
            )->all(),
            'series' => $series,
        ];
    }
}
