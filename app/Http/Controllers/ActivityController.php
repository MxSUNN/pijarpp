<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pemantauan aktivitas akun oleh super admin:
 * siapa yang pernah masuk, kapan terakhir online, dan apa saja yang dikerjakan.
 */
class ActivityController extends Controller
{
    // Akun dianggap online bila terlihat aktif dalam 5 menit terakhir
    public const ONLINE_MINUTES = 5;

    public const ROLE_LABELS = [
        'super_admin' => 'Super Admin',
        'admin_pijar_suar' => 'Admin PIJAR SUAR',
        'admin_kerma' => 'Admin Kerma',
        'kaprodi' => 'Kaprodi',
        'dosen' => 'Dosen',
    ];

    public const EVENT_LABELS = [
        'login' => 'Masuk',
        'logout' => 'Keluar',
        'login_failed' => 'Gagal masuk',
        'login_locked' => 'Akun terkunci sementara',
        'action' => 'Aksi (simpan / ubah / hapus)',
        'page_view' => 'Membuka halaman',
    ];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $role = $request->query('role');
        $status = $request->query('status');

        $onlineSince = now()->subMinutes(self::ONLINE_MINUTES);

        $users = DB::table('users')
            ->when($q !== '', fn ($x) => $x->where(function ($w) use ($q) {
                $like = '%' . $q . '%';
                $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('study_program', 'like', $like);
            }))
            ->when(array_key_exists((string) $role, self::ROLE_LABELS), fn ($x) => $x->where('role', $role))
            ->when($status === 'online', fn ($x) => $x->where('last_seen_at', '>=', $onlineSince))
            ->when($status === 'offline', fn ($x) => $x->whereNotNull('last_login_at')
                ->where(fn ($w) => $w->whereNull('last_seen_at')->orWhere('last_seen_at', '<', $onlineSince)))
            ->when($status === 'never', fn ($x) => $x->whereNull('last_login_at'))
            ->orderByRaw('last_seen_at IS NULL')
            ->orderByDesc('last_seen_at')
            ->orderBy('name')
            ->get();

        $ids = $users->pluck('id')->all() ?: [0];

        // Aktivitas terakhir tiap akun
        $lastIds = DB::table('user_activity_logs')
            ->whereIn('user_id', $ids)
            ->whereIn('event', ['action', 'page_view'])
            ->selectRaw('max(id) as mid')
            ->groupBy('user_id')
            ->pluck('mid');

        $lastActivity = DB::table('user_activity_logs')
            ->whereIn('id', $lastIds->all() ?: [0])
            ->get()
            ->keyBy('user_id');

        $todayActions = DB::table('user_activity_logs')
            ->whereIn('user_id', $ids)
            ->where('event', 'action')
            ->where('created_at', '>=', now()->startOfDay())
            ->selectRaw('user_id, count(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $stats = [
            'total' => DB::table('users')->count(),
            'online' => DB::table('users')->where('last_seen_at', '>=', $onlineSince)->count(),
            'never' => DB::table('users')->whereNull('last_login_at')->count(),
            'failed24h' => DB::table('user_activity_logs')
                ->whereIn('event', ['login_failed', 'login_locked'])
                ->where('created_at', '>=', now()->subDay())
                ->count(),
        ];

        $recent = DB::table('user_activity_logs')
            ->leftJoin('users', 'users.id', '=', 'user_activity_logs.user_id')
            ->orderByDesc('user_activity_logs.id')
            ->limit(25)
            ->get(['user_activity_logs.*', 'users.name as user_name', 'users.role as user_role']);

        return view('portal.activity.index', [
            'users' => $users,
            'lastActivity' => $lastActivity,
            'todayActions' => $todayActions,
            'stats' => $stats,
            'recent' => $recent,
            'filters' => ['q' => $q, 'role' => $role, 'status' => $status],
            'onlineSince' => $onlineSince,
            'roleLabels' => self::ROLE_LABELS,
            'eventLabels' => self::EVENT_LABELS,
        ]);
    }

    public function show(Request $request, int $id)
    {
        $user = DB::table('users')->where('id', $id)->first();

        abort_unless($user, 404);

        $event = $request->query('event');
        $from = $request->query('from');
        $to = $request->query('to');
        $q = trim((string) $request->query('q'));

        $logs = DB::table('user_activity_logs')
            ->where('user_id', $id)
            ->when(array_key_exists((string) $event, self::EVENT_LABELS), fn ($x) => $x->where('event', $event))
            ->when($from, fn ($x, $v) => $x->where('created_at', '>=', $v . ' 00:00:00'))
            ->when($to, fn ($x, $v) => $x->where('created_at', '<=', $v . ' 23:59:59'))
            ->when($q !== '', fn ($x) => $x->where('description', 'like', '%' . $q . '%'))
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        $summary = [
            'logins' => DB::table('user_activity_logs')->where('user_id', $id)->where('event', 'login')->count(),
            'failed' => DB::table('user_activity_logs')->where('user_id', $id)->whereIn('event', ['login_failed', 'login_locked'])->count(),
            'actions' => DB::table('user_activity_logs')->where('user_id', $id)->where('event', 'action')->count(),
            'views' => DB::table('user_activity_logs')->where('user_id', $id)->where('event', 'page_view')->count(),
        ];

        $audit = DB::table('audit_logs')
            ->where('user_id', $id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('portal.activity.show', [
            'user' => $user,
            'logs' => $logs,
            'summary' => $summary,
            'audit' => $audit,
            'filters' => ['event' => $event, 'from' => $from, 'to' => $to, 'q' => $q],
            'onlineSince' => now()->subMinutes(self::ONLINE_MINUTES),
            'roleLabels' => self::ROLE_LABELS,
            'eventLabels' => self::EVENT_LABELS,
        ]);
    }
}
