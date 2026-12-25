<?php

use App\Http\Controllers\Situs\SitusController;
use App\Http\Middleware\AturBahasaSitus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Website publik (tanpa awalan). Sistem internal ada di routes/web.php → /internal.
// Halaman yang sama tersedia di /... (Indonesia) dan /en/... (Inggris) dengan slug yang sama.
$halaman = function () {
    Route::controller(SitusController::class)->group(function () {
        Route::get('/', 'beranda')->name('situs.beranda');
        Route::get('/kursus', 'kursus')->name('situs.kursus');
        Route::get('/kompetisi', 'kompetisi')->name('situs.kompetisi');
        Route::get('/kompetisi/{kompetisi:slug}', 'kompetisiDetail')->name('situs.kompetisi.show');
        Route::get('/program-sekolah', 'programSekolah')->name('situs.program-sekolah');
        Route::get('/tentang-kami', 'tentang')->name('situs.tentang');
    });
};

Route::middleware(AturBahasaSitus::class . ':id')->group($halaman);
Route::prefix('en')->name('en.')->middleware(AturBahasaSitus::class . ':en')->group($halaman);

Route::get('/sitemap.xml', [SitusController::class, 'sitemap'])->name('situs.sitemap');

// Alamat lama sistem internal (sebelum pindah ke /internal) dialihkan permanen,
// supaya bookmark dan link yang sudah dibagikan tetap jalan. Hanya GET/HEAD.
// any() + fallback(): metode selain GET mendapat 404, bukan 405
Route::any('{lama}', function (Request $request) {
    if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
        abort(404);
    }

    $tujuan = '/internal/' . ltrim($request->path(), '/');

    try {
        $cocok = Route::getRoutes()->match(Request::create($tujuan, 'GET'));
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException) {
        abort(404);
    }

    // rute fallback ini sendiri cocok dengan alamat apa saja, jadi bukan bukti alamat lama
    abort_if($cocok->isFallback, 404);

    $query = $request->getQueryString();

    return redirect($tujuan . ($query ? '?' . $query : ''), 301);
})->where('lama', '.*')->fallback();
