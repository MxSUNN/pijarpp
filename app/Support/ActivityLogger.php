<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Mencatat riwayat aktivitas akun (login, logout, halaman yang dibuka, aksi simpan/ubah/hapus)
 * serta audit log. Kegagalan mencatat tidak boleh menggagalkan aksi utama.
 */
class ActivityLogger
{
    /** Nama tampilan tiap halaman / aksi, dipakai di riwayat aktivitas. */
    public const ROUTE_LABELS = [
        'portal.dashboard' => 'Membuka dashboard',
        'portal.dashboard.super_admin' => 'Membuka dashboard',
        'portal.dashboard.admin_pijar_suar' => 'Membuka dashboard',
        'portal.dashboard.admin_kerma' => 'Membuka dashboard',
        'portal.dashboard.kaprodi' => 'Membuka dashboard',
        'portal.dashboard.dosen' => 'Membuka dashboard',
        'portal.notifications.index' => 'Membuka daftar notifikasi',
        'portal.notifications.open' => 'Membuka sebuah notifikasi',
        'portal.notifications.readall' => 'Menandai semua notifikasi sudah dibaca',
        'portal.submissions' => 'Membuka daftar pengajuan',
        'portal.submissions.create' => 'Membuka formulir pengajuan baru',
        'portal.submissions.store' => 'Mengirim pengajuan baru',
        'portal.submissions.show' => 'Membuka detail pengajuan',
        'portal.submissions.decide' => 'Menyimpan keputusan pengajuan',
        'portal.submissions.assign' => 'Menetapkan praktisi atau mitra pada pengajuan',
        'portal.submissions.practitioners.destroy' => 'Menghapus praktisi dari pengajuan',
        'portal.submissions.schedules.destroy' => 'Menghapus jadwal pertemuan',
        'portal.submissions.plan.save' => 'Menyimpan rencana pertemuan (RPS mini dan jadwal)',
        'portal.submissions.plan.destroy' => 'Menghapus rencana pertemuan',
        'portal.submissions.meetings.finalize' => 'Menyatakan penentuan pertemuan selesai',
        'portal.submissions.meetings.reopen' => 'Membuka kembali penentuan pertemuan',
        'portal.submissions.evaluation.show' => 'Membuka formulir evaluasi dosen',
        'portal.submissions.evaluation.store' => 'Mengirim evaluasi dosen',
        'portal.directory' => 'Membuka data master',
        'portal.directory.save' => 'Menyimpan data master',
        'portal.directory.edit' => 'Membuka formulir ubah data master',
        'portal.directory.toggle' => 'Mengubah status aktif data master',
        'portal.directory.destroy' => 'Menghapus data master',
        'portal.kaprodi.index' => 'Membuka Data Kaprodi',
        'portal.courses.index' => 'Membuka Data Mata Kuliah',
        'portal.courses.store' => 'Menambah mata kuliah',
        'portal.courses.edit' => 'Membuka formulir ubah mata kuliah',
        'portal.courses.update' => 'Mengubah mata kuliah',
        'portal.courses.destroy' => 'Menghapus mata kuliah',
        'portal.schedules' => 'Membuka jadwal perkuliahan',
        'portal.materials' => 'Membuka pelaporan bahan mengajar',
        'portal.materials.edit' => 'Membuka formulir bahan mengajar',
        'portal.materials.save' => 'Menyimpan bahan mengajar',
        'portal.materials.review' => 'Membuka peninjauan bahan mengajar',
        'portal.materials.review.save' => 'Menyimpan hasil peninjauan bahan mengajar',
        'portal.administration' => 'Membuka halaman administrasi',
        'portal.administration.save' => 'Menambah data administrasi',
        'portal.administration.edit' => 'Membuka formulir ubah pengguna',
        'portal.administration.update' => 'Mengubah data pengguna',
        'portal.administration.toggle' => 'Mengubah status aktif akun',
        'portal.administration.destroy' => 'Menghapus akun',
        'portal.periods.index' => 'Membuka periode akademik',
        'portal.periods.store' => 'Menambah periode akademik',
        'portal.periods.update' => 'Mengubah periode akademik',
        'portal.periods.activate' => 'Mengaktifkan periode akademik',
        'portal.periods.adopt' => 'Memindahkan pengajuan lama ke periode',
        'portal.periods.destroy' => 'Menghapus periode akademik',
        'portal.import' => 'Membuka halaman impor data',
        'portal.import.template' => 'Mengunduh template impor',
        'portal.import.preview' => 'Memeriksa file impor',
        'portal.import.commit' => 'Menyimpan hasil impor data',
        'portal.reports.index' => 'Membuka laporan pelaksanaan kelas',
        'portal.reports.show' => 'Membuka laporan sebuah kelas',
        'portal.reports.export' => 'Mengekspor laporan kelas ke Excel',
        'portal.reports.export.show' => 'Mengekspor laporan satu kelas ke Excel',
        'portal.documents' => 'Membuka dokumen',
        'portal.documents.store' => 'Menambah dokumen',
        'portal.activity.index' => 'Membuka pemantauan aktivitas akun',
        'portal.activity.show' => 'Membuka riwayat aktivitas sebuah akun',
        'logout' => 'Keluar dari sistem',
    ];

    /** Halaman yang tidak dicatat (ramai dan tidak bermakna). */
    private const SKIP_ROUTES = ['portal.notifications.poll'];

    public static function record(
        ?int $userId,
        string $event,
        ?string $description = null,
        ?Request $request = null,
        ?string $email = null,
        ?string $route = null
    ): void {
        try {
            $request ??= request();

            DB::table('user_activity_logs')->insert([
                'user_id' => $userId,
                'email' => $email ? mb_substr($email, 0, 150) : null,
                'event' => $event,
                'description' => $description ? mb_substr($description, 0, 500) : null,
                'route' => $route ?? $request->route()?->getName(),
                'method' => $request->method(),
                'url' => mb_substr($request->path() === '/' ? '/' : '/' . $request->path(), 0, 500),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Catat satu baris audit log lengkap dengan alamat IP dan perangkat. */
    public static function audit(?Request $request, string $action, string $subject, string $details): void
    {
        try {
            $request ??= request();

            DB::table('audit_logs')->insert([
                'user_id' => $request->user()?->id,
                'action' => $action,
                'subject' => $subject,
                'details' => $details,
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Dipanggil middleware setelah setiap permintaan oleh pengguna yang sudah masuk. */
    public static function trackRequest(Request $request, int $status): void
    {
        $user = $request->user();
        $name = $request->route()?->getName();

        if (!$user || !$name || in_array($name, self::SKIP_ROUTES, true) || $request->ajax()) {
            return;
        }

        // Permintaan yang ditolak (403/404/419/422/5xx) tidak dihitung sebagai aktivitas berhasil
        if ($status >= 400) {
            return;
        }

        $isRead = in_array($request->method(), ['GET', 'HEAD'], true);
        $label = self::ROUTE_LABELS[$name] ?? ($isRead ? 'Membuka halaman ' . $name : 'Melakukan aksi ' . $name);

        // Sertakan nomor data bila ada di alamat (tanpa data isian apa pun, termasuk kata sandi)
        $params = collect($request->route()->parameters())
            ->only(['id', 'submission', 'schedule', 'row', 'link', 'type', 'period', 'format', 'sheet'])
            ->filter(fn ($v) => is_scalar($v))
            ->map(fn ($v, $k) => "$k=$v")
            ->implode(', ');

        if ($params !== '') {
            $label .= " ({$params})";
        }

        // Halaman yang sama dibuka berulang dalam 30 detik hanya dicatat sekali
        if ($isRead) {
            $dup = DB::table('user_activity_logs')
                ->where('user_id', $user->id)
                ->where('route', $name)
                ->where('event', 'page_view')
                ->where('created_at', '>=', now()->subSeconds(30))
                ->exists();

            if ($dup) {
                return;
            }
        }

        self::record($user->id, $isRead ? 'page_view' : 'action', $label, $request, null, $name);
    }
}
