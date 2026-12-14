<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Mengirim notifikasi di dalam website. Kegagalan kirim notifikasi
 * tidak boleh menggagalkan aksi utama (mis. menyimpan pengajuan).
 */
class Notifier
{
    /** Kirim ke daftar id user (aktif). $exceptUserId = pelaku, tidak ikut diberi notifikasi. */
    public static function send(
        iterable $userIds,
        string $type,
        string $title,
        ?string $body = null,
        ?string $url = null,
        ?int $submissionId = null,
        ?int $exceptUserId = null
    ): void {
        try {
            $ids = collect($userIds)
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->reject(fn ($id) => $id === $exceptUserId)
                ->values();

            if ($ids->isEmpty()) {
                return;
            }

            $recipients = DB::table('users')
                ->whereIn('id', $ids)
                ->where('is_active', true)
                ->pluck('id');

            $now = now();

            $rows = $recipients->map(fn ($id) => [
                'user_id' => $id,
                'type' => $type,
                'title' => mb_substr($title, 0, 200),
                'body' => $body,
                'url' => $url,
                'submission_id' => $submissionId,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();

            if ($rows) {
                DB::table('app_notifications')->insert($rows);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Id user berdasarkan role. */
    public static function roleUserIds(array $roles): array
    {
        return DB::table('users')
            ->whereIn('role', $roles)
            ->where('is_active', true)
            ->pluck('id')
            ->all();
    }

    /** Id akun login dosen untuk data dosen tertentu. */
    public static function lecturerUserIds(?int $lecturerId): array
    {
        if (!$lecturerId) {
            return [];
        }

        return DB::table('users')
            ->where('role', 'dosen')
            ->where('lecturer_id', $lecturerId)
            ->pluck('id')
            ->all();
    }
}
