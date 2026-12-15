<?php

use App\Http\Controllers\AcademicPeriodController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\Dashboard\AdminKermaDashboardController;
use App\Http\Controllers\Dashboard\AdminPijarSuarDashboardController;
use App\Http\Controllers\Dashboard\DashboardRedirectController;
use App\Http\Controllers\Dashboard\DosenDashboardController;
use App\Http\Controllers\Dashboard\KaprodiDashboardController;
use App\Http\Controllers\Dashboard\SuperAdminDashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\PublicAttendanceController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicEvaluationController;
use App\Http\Controllers\DosenEvaluationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ActivityController;
use App\Http\Middleware\TrackActivity;

/*
|--------------------------------------------------------------------------
| Halaman Publik
|--------------------------------------------------------------------------
*/

Route::get('/home', PublicController::class)->name('home');
Route::redirect('/', '/home');
Route::get('/presensi/{token}', [PublicAttendanceController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('attendance.show');

Route::post('/presensi/{token}/{schedule}', [PublicAttendanceController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('attendance.store');

Route::get('/evaluasi/{token}', [PublicEvaluationController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('evaluation.show');

Route::post('/evaluasi/{token}', [PublicEvaluationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('evaluation.store');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    Route::get('/lupa-password', [PasswordResetController::class, 'forgotForm'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'sendLink'])
    ->middleware('throttle:5,1')
    ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
    ->middleware('throttle:5,1')
    ->name('password.update');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Dashboard (wajib login)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', TrackActivity::class])->prefix('dashboard')->name('portal.')->group(function () {

    // Pengarah: /dashboard -> dashboard sesuai role
    Route::get('/', DashboardRedirectController::class)->name('dashboard');

    // Dashboard per role
    Route::get('/super-admin', [SuperAdminDashboardController::class, 'index'])
        ->middleware('role:super_admin')
        ->name('dashboard.super_admin');

    Route::get('/admin-pijar-suar', [AdminPijarSuarDashboardController::class, 'index'])
        ->middleware('role:admin_pijar_suar')
        ->name('dashboard.admin_pijar_suar');

    Route::get('/admin-kerma', [AdminKermaDashboardController::class, 'index'])
        ->middleware('role:admin_kerma')
        ->name('dashboard.admin_kerma');

    Route::get('/kaprodi', [KaprodiDashboardController::class, 'index'])
        ->middleware('role:kaprodi')
        ->name('dashboard.kaprodi');

    Route::get('/dosen', [DosenDashboardController::class, 'index'])
        ->middleware('role:dosen')
        ->name('dashboard.dosen');

    // Notifikasi (lonceng)
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifikasi/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.readall');
    Route::get('/notifikasi/{id}/buka', [NotificationController::class, 'open'])->name('notifications.open');

    // Pengajuan
    Route::get('/pengajuan', [PortalController::class, 'submissions'])
        ->name('submissions');

    Route::get('/pengajuan/buat', [PortalController::class, 'createSubmission'])
        ->middleware('role:kaprodi')
        ->name('submissions.create');

    Route::post('/pengajuan', [PortalController::class, 'storeSubmission'])
        ->middleware('role:kaprodi')
        ->name('submissions.store');

    Route::get('/pengajuan/{id}', [PortalController::class, 'showSubmission'])
        ->name('submissions.show');

    Route::patch('/pengajuan/{id}/keputusan', [PortalController::class, 'decide'])
        ->middleware('role:super_admin,admin_pijar_suar')
        ->name('submissions.decide');

    Route::patch('/pengajuan/{id}/penugasan', [PortalController::class, 'assign'])
        ->middleware('role:super_admin,admin_pijar_suar,admin_kerma')
        ->name('submissions.assign');

    Route::delete('/pengajuan/{id}/praktisi/{link}', [PortalController::class, 'unassignPractitioner'])
        ->middleware('role:super_admin,admin_pijar_suar,admin_kerma')
        ->name('submissions.practitioners.destroy');

    Route::delete('/pengajuan/{id}/jadwal/{schedule}', [PortalController::class, 'destroySchedule'])
        ->middleware('role:super_admin,kaprodi,dosen')
        ->name('submissions.schedules.destroy');

    // Rencana pertemuan = RPS mini + jadwal dalam satu form.
    // Dosen mengisi sebelum Selesai/Approved; super admin boleh kapan saja.
    Route::post('/pengajuan/{id}/pertemuan', [PortalController::class, 'savePlan'])
        ->middleware('role:dosen,super_admin')
        ->name('submissions.plan.save');

    Route::delete('/pengajuan/{id}/pertemuan/{row}', [PortalController::class, 'destroyPlan'])
        ->middleware('role:dosen,super_admin')
        ->name('submissions.plan.destroy');

    Route::post('/pengajuan/{id}/jadwal-selesai', [PortalController::class, 'finalizeMeetings'])
        ->middleware('role:dosen')
        ->name('submissions.meetings.finalize');

    Route::post('/pengajuan/{id}/jadwal-buka', [PortalController::class, 'reopenMeetings'])
        ->middleware('role:dosen')
        ->name('submissions.meetings.reopen');

        Route::get('/pengajuan/{id}/evaluasi', [DosenEvaluationController::class, 'show'])
        ->middleware('role:dosen')
        ->name('submissions.evaluation.show');

    Route::post('/pengajuan/{id}/evaluasi', [DosenEvaluationController::class, 'store'])
        ->middleware('role:dosen')
        ->name('submissions.evaluation.store');

    // Data Kaprodi (data master khusus akun dengan role Kaprodi)
    Route::get('/data-kaprodi', [PortalController::class, 'kaprodiData'])
        ->middleware('role:super_admin')
        ->name('kaprodi.index');

    // Pemantauan aktivitas akun (khusus super admin)
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/aktivitas-akun', [ActivityController::class, 'index'])->name('activity.index');
        Route::get('/aktivitas-akun/{id}', [ActivityController::class, 'show'])->whereNumber('id')->name('activity.show');
    });

    // Data master
    Route::get('/data/{type}', [PortalController::class, 'directory'])
        ->middleware('role:super_admin,admin_pijar_suar,admin_kerma')
        ->name('directory');

    Route::post('/data/{type}/{id?}', [PortalController::class, 'saveDirectory'])
        ->middleware('role:super_admin,admin_pijar_suar,admin_kerma')
        ->name('directory.save');

    Route::get('/data/{type}/{id}/edit', [PortalController::class, 'editDirectory'])
        ->middleware('role:super_admin,admin_pijar_suar,admin_kerma')
        ->name('directory.edit');

    Route::patch('/data/{type}/{id}/status', [PortalController::class, 'toggleDirectory'])
        ->middleware('role:super_admin,admin_pijar_suar,admin_kerma')
        ->name('directory.toggle');

    Route::delete('/data/{type}/{id}', [PortalController::class, 'destroyDirectory'])
        ->middleware('role:super_admin')
        ->name('directory.destroy');

    // Data Mata Kuliah (tambah/ubah/hapus satu per satu, selain lewat Impor)
    Route::middleware('role:super_admin,admin_pijar_suar')->group(function () {
        Route::get('/mata-kuliah', [CourseController::class, 'index'])->name('courses.index');
        Route::post('/mata-kuliah', [CourseController::class, 'store'])->name('courses.store');
        Route::get('/mata-kuliah/{id}/edit', [CourseController::class, 'edit'])->name('courses.edit');
        Route::put('/mata-kuliah/{id}', [CourseController::class, 'update'])->name('courses.update');
        Route::delete('/mata-kuliah/{id}', [CourseController::class, 'destroy'])->name('courses.destroy');
    });

    // Jadwal
    Route::get('/jadwal', [PortalController::class, 'schedules'])
        ->name('schedules');

    // Bahan mengajar
    Route::get('/bahan-mengajar', [PortalController::class, 'materials'])
        ->name('materials');

    Route::get('/bahan-mengajar/{submission}', [PortalController::class, 'editMaterial'])
        ->middleware('role:dosen,kaprodi')
        ->name('materials.edit');

    Route::put('/bahan-mengajar/{submission}', [PortalController::class, 'saveMaterial'])
        ->middleware('role:dosen,kaprodi')
        ->name('materials.save');

    // Peninjauan bahan mengajar oleh admin
    Route::get('/bahan-mengajar/{submission}/tinjau', [PortalController::class, 'reviewMaterial'])
        ->middleware('role:super_admin,admin_pijar_suar')
        ->name('materials.review');

    Route::patch('/bahan-mengajar/{submission}/tinjau', [PortalController::class, 'saveReview'])
        ->middleware('role:super_admin,admin_pijar_suar')
        ->name('materials.review.save');

    // Administrasi
    Route::get('/administrasi/{type}', [PortalController::class, 'administration'])
        ->middleware('role:super_admin')
        ->name('administration');

    Route::post('/administrasi/{type}', [PortalController::class, 'saveAdministration'])
        ->middleware('role:super_admin')
        ->name('administration.save');

    Route::get('/administrasi/{type}/{id}/edit', [PortalController::class, 'editAdministration'])
        ->middleware('role:super_admin')
        ->name('administration.edit');

    Route::put('/administrasi/{type}/{id}', [PortalController::class, 'updateAdministration'])
        ->middleware('role:super_admin')
        ->name('administration.update');

    Route::patch('/administrasi/{type}/{id}/status', [PortalController::class, 'toggleAdministration'])
        ->middleware('role:super_admin')
        ->name('administration.toggle');

    Route::delete('/administrasi/{type}/{id}', [PortalController::class, 'destroyAdministration'])
        ->middleware('role:super_admin')
        ->name('administration.destroy');
        
    // Periode akademik (khusus super admin)
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/periode', [AcademicPeriodController::class, 'index'])->name('periods.index');
        Route::post('/periode', [AcademicPeriodController::class, 'store'])->name('periods.store');
        Route::put('/periode/{period}', [AcademicPeriodController::class, 'update'])->name('periods.update');
        Route::patch('/periode/{period}/aktifkan', [AcademicPeriodController::class, 'activate'])->name('periods.activate');
        Route::patch('/periode/{period}/pengajuan-lama', [AcademicPeriodController::class, 'adopt'])->name('periods.adopt');
        Route::delete('/periode/{period}', [AcademicPeriodController::class, 'destroy'])->name('periods.destroy');
    });

    // Impor data (khusus super admin)
    Route::get('/impor', [ImportController::class, 'index'])
        ->middleware('role:super_admin')
        ->name('import');

    Route::get('/impor/template/{format}/{sheet?}', [ImportController::class, 'template'])
        ->middleware('role:super_admin')
        ->name('import.template');

    Route::post('/impor/periksa', [ImportController::class, 'preview'])
        ->middleware('role:super_admin')
        ->name('import.preview');

    Route::post('/impor/simpan', [ImportController::class, 'commit'])
        ->middleware('role:super_admin')
        ->name('import.commit');

    // Laporan pelaksanaan kelas
    Route::get('/laporan', [ReportController::class, 'index'])
        ->middleware('role:super_admin,admin_pijar_suar')
        ->name('reports.index');

    Route::get('/laporan-ekspor/excel', [ReportController::class, 'exportExcel'])
        ->middleware('role:super_admin,admin_pijar_suar')
        ->name('reports.export');

    Route::get('/laporan/{id}/excel', [ReportController::class, 'exportShowExcel'])
        ->middleware('role:super_admin,admin_pijar_suar')
        ->name('reports.export.show');

    Route::get('/laporan/{id}', [ReportController::class, 'show'])
        ->middleware('role:super_admin,admin_pijar_suar')
        ->name('reports.show');

    // Dokumen
    Route::get('/dokumen', [PortalController::class, 'documents'])
        ->name('documents');

    Route::post('/dokumen', [PortalController::class, 'storeDocument'])
        ->middleware('role:super_admin,admin_pijar_suar')
        ->name('documents.store');
});