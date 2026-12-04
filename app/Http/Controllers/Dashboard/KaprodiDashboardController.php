<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;

class KaprodiDashboardController extends BaseDashboardController
{
    public function index(Request $request)
    {
        // Sudah dibatasi ke prodi milik kaprodi
        $query = $this->submissionsQuery($request);

        return view('dashboard.kaprodi', $this->baseData($request) + [
            'charts' => [
                'bar' => $this->lecturerChart($query, 'Pengajuan per Dosen di Prodi Anda'),
                'pie' => $this->statusChart($query),
            ],
        ]);
    }
}
