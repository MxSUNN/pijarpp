<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPijarSuarDashboardController extends BaseDashboardController
{
    public function index(Request $request)
    {
        $query = $this->submissionsQuery($request);

        return view('dashboard.admin_pijar_suar', $this->baseData($request) + [
            // Pengajuan yang menunggu keputusan
            'pending' => DB::table('submissions')
                ->where('approval_status', 'submitted')
                ->latest()
                ->limit(5)
                ->get(),
            // Header: pengajuan yang masih menunggu keputusan (diajukan / ditinjau)
            'awaitingDecision' => (clone $query)
                ->whereIn('approval_status', ['submitted', 'under_review'])
                ->count(),
            'charts' => [
                'bar' => $this->groupedChart($query, 'study_program', 'Pengajuan per Program Studi', 'Tanpa prodi'),
                'pie' => $this->statusChart($query),
            ],
        ]);
    }
}
