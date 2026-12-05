<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuperAdminDashboardController extends BaseDashboardController
{
    public function index(Request $request)
    {
        $query = $this->submissionsQuery($request);

        return view('dashboard.super_admin', $this->baseData($request) + [
            'totalUsers'  => DB::table('users')->count(),
            // Header: jumlah akun aktif di sistem
            'activeUsers' => DB::table('users')->where('is_active', true)->count(),
            'recentAudit' => DB::table('audit_logs')->latest()->limit(5)->get(),
            'charts' => [
                'bar' => $this->groupedChart($query, 'study_program', 'Pengajuan per Program Studi', 'Tanpa prodi'),
                'pie' => $this->statusChart($query),
            ],
        ]);
    }
}
