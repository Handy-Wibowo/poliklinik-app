<?php

namespace App\Providers;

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
        // Dropdown notifikasi ada di header, jadi datanya dibutuhkan hampir
        // setiap halaman. Disuntikkan lewat view composer supaya tidak ada
        // controller yang perlu mengirim variabel ini satu per satu.
        View::composer('components.partials.header', function ($view): void {
            if (! auth()->check()) {
                $view->with('notifikasiTerbaru', collect());
                $view->with('jumlahBelumDibaca', 0);

                return;
            }

            $pengguna = auth()->user();

            // Hanya notifikasi milik pengguna yang login, terbaru lebih dulu.
            $view->with('jumlahBelumDibaca', $pengguna->unreadNotifications()->count());
            $view->with(
                'notifikasiTerbaru',
                $pengguna->notifications()->orderByDesc('created_at')->take(5)->get()
            );
        });
    }
}
