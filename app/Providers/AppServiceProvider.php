<?php

namespace App\Providers;

use App\Listeners\CatatAktivitasLogin;
use Illuminate\Support\Facades\Event;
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
        Event::subscribe(CatatAktivitasLogin::class);

        // dompdf hanya membaca file di dalam "chroot" (bawaannya folder aplikasi). Di hosting, folder publik
        // (public_html: logo, watermark rapor) berada di luar folder aplikasi, jadi ikut diizinkan.
        // Dihitung saat runtime karena public_path() baru benar setelah usePublicPath() di index.php.
        config(['dompdf.options.chroot' => array_values(array_unique(array_filter([
            realpath(base_path()),
            realpath(public_path()),
        ])))]);
    }
}
