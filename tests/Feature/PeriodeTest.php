<?php

use App\Models\Keuangan;
use App\Support\Periode;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

beforeEach(fn () => Carbon::setTestNow('2026-12-20 10:00:00'));
afterEach(fn () => Carbon::setTestNow());

function periodeDari(array $query): Periode
{
    return Periode::dariRequest(Request::create('/dashboard', 'GET', $query));
}

test('tanpa pilihan, periode adalah bulan ini', function () {
    $p = periodeDari([]);

    expect($p->tahun)->toBe(2026)->and($p->bulan)->toBe(12)
        ->and($p->sekarang())->toBeTrue()->and($p->setahun())->toBeFalse()
        ->and($p->label())->toBe('Desember 2026');
});

test('bulan dan tahun terpilih', function () {
    $p = periodeDari(['bulan' => '11', 'tahun' => '2026']);

    expect($p->bulan)->toBe(11)->and($p->sekarang())->toBeFalse()
        ->and($p->label())->toBe('November 2026')
        ->and($p->awal()->toDateString())->toBe('2026-11-01')
        ->and($p->akhir()->toDateString())->toBe('2026-11-30')
        ->and($p->query())->toBe(['bulan' => 11, 'tahun' => 2026]);
});

test('semua bulan berarti satu tahun penuh', function () {
    $p = periodeDari(['bulan' => 'semua', 'tahun' => '2025']);

    expect($p->setahun())->toBeTrue()->and($p->bulan)->toBeNull()
        ->and($p->label())->toBe('2025')
        ->and($p->awal()->toDateString())->toBe('2025-01-01')
        ->and($p->akhir()->toDateString())->toBe('2025-12-31')
        ->and($p->query())->toBe(['bulan' => 'semua', 'tahun' => 2025]);
});

test('normalisasi input tidak valid atau masa depan ke bulan ini', function (array $query) {
    $p = periodeDari($query);

    expect([$p->tahun, $p->bulan])->toBe([2026, 12]);
})->with([
    'bulan 13'          => [['bulan' => '13', 'tahun' => '2026']],
    'bulan 0'           => [['bulan' => '0', 'tahun' => '2026']],
    'tahun teks'        => [['bulan' => '5', 'tahun' => 'abc']],
    'tahun jauh'        => [['bulan' => '5', 'tahun' => '2099']],
    'bulan depan'       => [['bulan' => '1', 'tahun' => '2027']],
    'tahun terlalu tua' => [['bulan' => '5', 'tahun' => '1999']],
    'bulan array'       => [['bulan' => ['x'], 'tahun' => '2026']],
]);

test('semua bulan di tahun depan dinormalkan ke bulan ini', function () {
    $p = periodeDari(['bulan' => 'semua', 'tahun' => '2027']);

    expect([$p->tahun, $p->bulan])->toBe([2026, 12]);
});

test('bulan grafik per bulan: 6 bulan berakhir di bulan terpilih', function () {
    $bulan = periodeDari(['bulan' => '11', 'tahun' => '2026'])->bulanGrafik();

    expect($bulan)->toHaveCount(6)
        ->and($bulan[0]->format('Y-m'))->toBe('2026-06')
        ->and(end($bulan)->format('Y-m'))->toBe('2026-11')
        ->and(periodeDari(['bulan' => '11', 'tahun' => '2026'])->judulTren())->toBe('6 bulan s.d. November 2026');
});

test('bulan grafik setahun: Januari–Desember, dipotong s.d. bulan ini pada tahun berjalan', function () {
    $lalu = periodeDari(['bulan' => 'semua', 'tahun' => '2025']);
    expect($lalu->bulanGrafik())->toHaveCount(12)
        ->and($lalu->bulanGrafik()[0]->format('Y-m'))->toBe('2025-01')
        ->and($lalu->judulTren())->toBe('Januari–Desember 2025');

    Carbon::setTestNow('2026-03-05');
    $berjalan = periodeDari(['bulan' => 'semua', 'tahun' => '2026']);
    $bulan = $berjalan->bulanGrafik();
    expect($bulan)->toHaveCount(3)
        ->and(end($bulan)->format('Y-m'))->toBe('2026-03')
        ->and($berjalan->judulTren())->toBe('Januari–Maret 2026')
        ->and($berjalan->akhir()->toDateString())->toBe('2026-12-31');
});

test('pilihan tahun dari data tertua sampai tahun ini, terbaru dulu', function () {
    expect(Periode::pilihanTahun())->toBe([2026]);

    Keuangan::create(['tanggal' => '2024-07-01', 'tipe' => 'masuk', 'kategori' => 'SPP', 'jumlah' => 1]);

    expect(Periode::pilihanTahun())->toBe([2026, 2025, 2024]);
});

test('bulan grafik berisi CarbonImmutable awal bulan', function () {
    $b = periodeDari([])->bulanGrafik();

    expect($b[0])->toBeInstanceOf(CarbonImmutable::class)->and($b[0]->day)->toBe(1);
});
