<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DosenDashboardController extends BaseDashboardController
{
    public function index(Request $request)
    {
        // Sudah dibatasi ke pengajuan milik dosen ini
        $query = $this->submissionsQuery($request);

        return view('dashboard.dosen', $this->baseData($request) + [
            'upcomingSchedules' => DB::table('schedules')->orderBy('date')->limit(5)->get(),
            'charts' => [
                'bar' => $this->monthlyChart($query, 6, 'Pengajuan Saya per Bulan'),
                'pie' => $this->statusChart($query, 'Status Pengajuan Saya'),
            ],
        ]);
    }
}
