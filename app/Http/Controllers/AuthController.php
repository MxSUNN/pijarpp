<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AuthController
{
    // Berapa kali boleh salah sebelum dikunci
    private const MAX_ATTEMPTS = 3;

    // Lama kunci (menit) per tingkat: kunci ke-1 = 1 menit, ke-2 = 3 menit, dst.
    // Kalau tingkatnya habis, angka terakhir dipakai terus.
    private const LOCK_MINUTES = [1, 3, 5, 10, 15];

    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Satu "kunci" per kombinasi email + alamat IP
        $key = sha1(strtolower($data['email']) . '|' . $request->ip());
        $lockKey = "login:lock:$key";   // sampai kapan dikunci
        $failKey = "login:fail:$key";   // jumlah salah di putaran ini
        $levelKey = "login:level:$key"; // sudah berapa kali dikunci

        // 1. Masih dalam masa kunci?
        $lockedUntil = Cache::get($lockKey);
        if ($lockedUntil && $lockedUntil > now()->timestamp) {
            ActivityLogger::record(null, 'login_locked', 'Percobaan masuk saat akun terkunci sementara', $request, $data['email'], 'login.store');

            return $this->lockedResponse($lockedUntil - now()->timestamp);
        }

        // 2. Coba login
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            $fails = Cache::get($failKey, 0) + 1;

            ActivityLogger::record(
                DB::table('users')->where('email', $data['email'])->value('id'),
                'login_failed',
                'Gagal masuk: email atau kata sandi tidak sesuai (percobaan ke-' . $fails . ')',
                $request,
                $data['email'],
                'login.store'
            );

            // Sudah mencapai batas -> kunci, makin lama tiap kali
            if ($fails >= self::MAX_ATTEMPTS) {
                $level = Cache::get($levelKey, 0);
                $minutes = self::LOCK_MINUTES[min($level, count(self::LOCK_MINUTES) - 1)];
                $until = now()->addMinutes($minutes);

                Cache::put($lockKey, $until->timestamp, $until);
                // Tingkat diingat sampai 1 jam setelah masa kunci berakhir
                Cache::put($levelKey, $level + 1, now()->addMinutes($minutes + 60));
                Cache::forget($failKey);

                return $this->lockedResponse($minutes * 60);
            }

            Cache::put($failKey, $fails, now()->addMinutes(30));
            $sisa = self::MAX_ATTEMPTS - $fails;

            return back()
                ->withErrors(['email' => "Email atau kata sandi tidak sesuai. Sisa percobaan: {$sisa}."])
                ->onlyInput('email');
        }

        if (! $request->user()->is_active) {
            ActivityLogger::record($request->user()->id, 'login_failed', 'Gagal masuk: akun tidak aktif', $request, $data['email'], 'login.store');
            Auth::logout();

            return back()->withErrors(['email' => 'Akun tidak aktif.']);
        }

        // 3. Berhasil -> hitungan salah dan tingkat kunci direset
        Cache::forget($lockKey);
        Cache::forget($failKey);
        Cache::forget($levelKey);

        $request->session()->regenerate();

        DB::table('users')->where('id', $request->user()->id)->update([
            'last_login_at' => now(),
            'last_seen_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        ActivityLogger::record($request->user()->id, 'login', 'Berhasil masuk ke sistem', $request, $data['email'], 'login.store');

        return redirect()->intended(route('portal.dashboard'));
    }

    public function destroy(Request $request)
    {
        if ($request->user()) {
            ActivityLogger::record($request->user()->id, 'logout', 'Keluar dari sistem', $request, $request->user()->email, 'logout');

            // Keluar = tidak lagi online
            DB::table('users')->where('id', $request->user()->id)->update(['last_seen_at' => now()]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function lockedResponse(int $seconds)
    {
        return back()
            ->withErrors(['email' => 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . $this->formatWait($seconds) . '.'])
            ->onlyInput('email');
    }

    private function formatWait(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . ' detik';
        }

        $menit = intdiv($seconds, 60);
        $detik = $seconds % 60;

        return $detik > 0 ? "{$menit} menit {$detik} detik" : "{$menit} menit";
    }
}
