<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Data lonceng notifikasi untuk layout portal
        View::composer('layouts.portal', function ($view) {
            $user = auth()->user();

            try {
                if (!$user) {
                    throw new \RuntimeException('guest');
                }

                $view->with('notifUnread', DB::table('app_notifications')
                    ->where('user_id', $user->id)
                    ->whereNull('read_at')
                    ->count());

                $view->with('notifLatest', DB::table('app_notifications')
                    ->where('user_id', $user->id)
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get());
            } catch (\Throwable $e) {
                // Tabel belum dimigrate atau belum login: lonceng kosong
                $view->with('notifUnread', 0)->with('notifLatest', collect());
            }
        });
    }
}
