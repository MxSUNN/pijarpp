<?php

namespace App\Http\Middleware;

use App\Support\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memperbarui "terakhir online" dan mencatat aktivitas akun yang sedang masuk.
 */
class TrackActivity
{
    // Penanda online diperbarui paling cepat setiap 60 detik agar database tidak terbebani
    private const TOUCH_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $request->route()?->getName() !== 'portal.notifications.poll') {
            $this->touch($user);
        }

        // Notifikasi poll (AJAX) hanya menyegarkan penanda online, tidak dicatat sebagai aktivitas
        $response = $next($request);

        if ($user) {
            ActivityLogger::trackRequest($request, $response->getStatusCode());
        }

        return $response;
    }

    private function touch(object $user): void
    {
        try {
            $last = $user->last_seen_at ? \Carbon\Carbon::parse($user->last_seen_at) : null;

            if (!$last || $last->diffInSeconds(now()) >= self::TOUCH_SECONDS) {
                DB::table('users')->where('id', $user->id)->update(['last_seen_at' => now()]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
