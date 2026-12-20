<?php

use App\Providers\AppServiceProvider;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;

// Di hosting, folder publik (public_html) berada di luar folder aplikasi. Gambar di sana
// (logo, watermark rapor) harus tetap bisa dibaca dompdf.
test('gambar dari folder publik di luar folder aplikasi ikut tercetak di PDF', function () {
    $publik = sys_get_temp_dir() . '/public_html_uji_' . uniqid();
    File::ensureDirectoryExists($publik . '/images');
    File::copy(base_path('public/images/watermark-rapor.png'), $publik . '/images/watermark-rapor.png');

    try {
        app()->usePublicPath($publik);
        (new AppServiceProvider(app()))->boot();

        $pdf = Pdf::loadHTML('<img src="' . public_path('images/watermark-rapor.png') . '" width="100">')->output();

        expect(config('dompdf.options.chroot'))->toContain(realpath($publik))
            ->and($pdf)->toContain('/Subtype /Image');
    } finally {
        File::deleteDirectory($publik);
    }
});
