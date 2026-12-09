<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminKermaDashboardController extends BaseDashboardController
{
    public function index(Request $request)
    {
        $approved = $this->submissionsQuery($request)->where('approval_status', 'approved');

        return view('dashboard.admin_kerma', $this->baseData($request) + [
            // Pengajuan disetujui yang mitranya belum ditugaskan
            'needAssignment' => DB::table('submissions')
                ->where('approval_status', 'approved')
                ->where('partner_status', 'not_assigned')
                ->latest()
                ->limit(5)
                ->get(),
            // Header: pengajuan disetujui yang belum punya mitra
            'withoutPartner' => (clone $approved)->where('partner_status', 'not_assigned')->count(),
            'charts' => [
                // Bar ditumpuk per status mitra, sama dengan pie di sebelahnya
                'bar' => $this->groupedChart(
                    $approved, 'study_program', 'Pengajuan Disetujui per Program Studi', 'Tanpa prodi',
                    'partner_status', self::PARTNER_LABELS,
                ),
                'pie' => $this->partnerChart($approved, 'Status Mitra (pengajuan disetujui)'),
            ],
        ]);
    }
}
