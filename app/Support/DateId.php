<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Format tanggal dan waktu berbahasa Indonesia.
 *   DateId::full('2026-12-15')            => "Selasa, 15 Desember 2026"
 *   DateId::range('2026-12-15','2026-12-17') => "Selasa, 15 Desember 2026 s.d. Kamis, 17 Desember 2026"
 *   DateId::dateTime($timestamp)          => "Selasa, 15 Desember 2026, 14:05:09 WIB"
 */
class DateId
{
    private const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private const MONTHS = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    private static function parse(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return $value instanceof \DateTimeInterface
                ? Carbon::instance($value)
                : Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }

    /** "Selasa, 15 Desember 2026" */
    public static function full(mixed $value, string $fallback = '—'): string
    {
        $d = self::parse($value);

        return $d
            ? self::DAYS[$d->dayOfWeek] . ', ' . $d->day . ' ' . self::MONTHS[$d->month] . ' ' . $d->year
            : $fallback;
    }

    /** "Sel, 15 Des 2026" untuk tempat yang sempit */
    public static function short(mixed $value, string $fallback = '—'): string
    {
        $d = self::parse($value);

        return $d
            ? substr(self::DAYS[$d->dayOfWeek], 0, 3) . ', ' . $d->day . ' ' . substr(self::MONTHS[$d->month], 0, 3) . ' ' . $d->year
            : $fallback;
    }

    /** Rentang tanggal; satu hari ditulis sekali saja. */
    public static function range(mixed $start, mixed $end = null, string $fallback = '—'): string
    {
        $a = self::parse($start);

        if (!$a) {
            return $fallback;
        }

        $b = self::parse($end) ?? $a;

        return $a->toDateString() === $b->toDateString()
            ? self::full($a)
            : self::full($a) . ' s.d. ' . self::full($b);
    }

    /** "Selasa, 15 Desember 2026, 14:05:09 WIB" (waktu disimpan di zona aplikasi, ditampilkan WIB). */
    public static function dateTime(mixed $value, bool $seconds = true, string $fallback = '—'): string
    {
        $d = self::parse($value);

        if (!$d) {
            return $fallback;
        }

        $d = $d->copy()->setTimezone(config('app.display_timezone', 'Asia/Jakarta'));

        return self::full($d) . ', ' . $d->format($seconds ? 'H:i:s' : 'H:i') . ' WIB';
    }

    /** "5 menit yang lalu", "kemarin", dst. */
    public static function ago(mixed $value, string $fallback = 'Belum pernah'): string
    {
        $d = self::parse($value);

        if (!$d) {
            return $fallback;
        }

        $seconds = max(0, now()->diffInSeconds($d, false) * -1);

        return match (true) {
            $seconds < 60 => 'baru saja',
            $seconds < 3600 => intdiv((int) $seconds, 60) . ' menit yang lalu',
            $seconds < 86400 => intdiv((int) $seconds, 3600) . ' jam yang lalu',
            $seconds < 86400 * 30 => intdiv((int) $seconds, 86400) . ' hari yang lalu',
            default => self::full($d),
        };
    }
}
