<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminKermaDashboardController extends BaseDashboardController
{
    public function index(Request $request)
    {
        $approved = $this->submissionsQuery($request)->where('approval_status', 'approved');

        $partner = $this->groupedChart($approved, 'partner_status', 'Status Mitra (pengajuan disetujui)');
        $partner['labels'] = array_map(
            fn ($s) => ['assigned' => 'Sudah ada mitra', 'not_assigned' => 'Belum ada mitra'][$s] ?? $s,
            $partner['labels']
        );

        return view('dashboard.admin_kerma', $this->baseData($request) + [
            // Pengajuan disetujui yang mitranya belum ditugaskan
            'needAssignment' => DB::table('submissions')
                ->where('approval_status', 'approved')
                ->where('partner_status', 'not_assigned')
                ->latest()
                ->limit(5)
                ->get(),
            'charts' => [
                'bar' => $this->groupedChart($approved, 'study_program', 'Pengajuan Disetujui per Program Studi', 'Tanpa prodi'),
                'pie' => $partner,
            ],
        ]);
    }
}
