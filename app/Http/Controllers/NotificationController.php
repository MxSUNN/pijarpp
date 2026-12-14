<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('portal.notifications', [
            'items' => DB::table('app_notifications')
                ->where('user_id', $request->user()->id)
                ->orderByDesc('id')
                ->paginate(20),
        ]);
    }

    /** Tandai dibaca lalu arahkan ke halaman tujuan notifikasi. */
    public function open(Request $request, int $id)
    {
        $n = DB::table('app_notifications')
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_unless($n, 404);

        if (!$n->read_at) {
            DB::table('app_notifications')->where('id', $id)->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect($n->url ?: route('portal.notifications.index'));
    }

    public function readAll(Request $request)
    {
        DB::table('app_notifications')
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        return back();
    }

    /** Dipanggil JavaScript tiap 30 detik: jumlah belum dibaca + notifikasi yang belum pernah jadi pop-up. */
    public function poll(Request $request)
    {
        $userId = $request->user()->id;

        $fresh = DB::table('app_notifications')
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->whereNull('toasted_at')
            ->orderBy('id')
            ->limit(3)
            ->get(['id', 'title', 'body']);

        if ($fresh->isNotEmpty()) {
            DB::table('app_notifications')
                ->whereIn('id', $fresh->pluck('id'))
                ->update(['toasted_at' => now()]);
        }

        return response()->json([
            'unread' => DB::table('app_notifications')
                ->where('user_id', $userId)
                ->whereNull('read_at')
                ->count(),
            'fresh' => $fresh->map(fn ($n) => [
                'title' => $n->title,
                'body' => $n->body,
                'open_url' => route('portal.notifications.open', $n->id),
            ])->values(),
        ]);
    }
}
