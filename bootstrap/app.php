<?php

require_once __DIR__ . '/../app/Helpers/PermissionHelper.php';
require_once __DIR__ . '/../app/Helpers/SitusHelper.php';

use Illuminate\Foundation\Application;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\PermissionMiddleware;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Sistem internal di /internal, website publik di akar domain.
        then: function () {
            \Illuminate\Support\Facades\Route::middleware('web')->prefix('internal')
                ->group(base_path('routes/web.php'));
            \Illuminate\Support\Facades\Route::middleware('web')
                ->group(base_path('routes/situs.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'catat-unduhan' => \App\Http\Middleware\CatatUnduhan::class,
        ]);

        // Dijalankan setelah route model binding pada semua route web.
        $middleware->web(append: [
            \App\Http\Middleware\PastikanAksesData::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Token formulir basi (sesi habis, tombol Kembali, tab lama): jangan tampilkan "419 Page Expired".
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            if (! auth()->check()) {
                return redirect()->guest(route('login'))
                    ->withInput($request->only('username'))
                    ->withErrors(['sesi' => 'Sesi Anda sudah habis, silakan login lagi.']);
            }

            return $request->is('internal/login')
                ? redirect()->route('dashboard')
                : redirect()->back()->withErrors(['sesi' => 'Halaman sudah kedaluwarsa dan perubahan belum tersimpan. Silakan ulangi.']);
        });

        // Kiriman melebihi post_max_size (mis. banyak foto HP sekaligus): kembali ke form dengan pesan jelas.
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e) {
            return redirect()->back()->withErrors([
                'unggahan' => 'Ukuran file yang dikirim melebihi batas server. Unggah lebih sedikit foto sekaligus atau perkecil ukurannya.',
            ]);
        });
    })->create();