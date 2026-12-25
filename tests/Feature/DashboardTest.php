<?php

use App\Models\Absensi;
use App\Models\Cabang;
use App\Models\Jadwal;
use App\Models\Keuangan;
use App\Models\Peserta;
use App\Models\Sekolah;
use App\Models\User;
use App\Support\DataGrafik;
use Database\Seeders\PermissionSeeder;

beforeEach(function () {
    \Carbon\Carbon::setTestNow('2026-12-20 10:00:00');
    $this->seed(PermissionSeeder::class);
    $this->cjr = Cabang::create(['nama_cabang' => 'CIANJUR', 'kode_cabang' => 'CJR001']);
    $this->bdg = Cabang::create(['nama_cabang' => 'BANDUNG', 'kode_cabang' => 'BDG001']);
    $this->sekolah = Sekolah::create([
        'cabang_id' => $this->cjr->id, 'nama_sekolah' => 'SD Kreatif', 'alamat' => '-', 'kontak' => '-',
        'tgl_mulai_kerjasama' => now()->toDateString(),
    ]);
    $this->peserta = Peserta::create(['sekolah_id' => $this->sekolah->id, 'nama' => 'Budi', 'jenis_kelamin' => 'L']);

    Keuangan::create(['cabang_id' => $this->cjr->id, 'tanggal' => now()->toDateString(), 'tipe' => 'masuk', 'kategori' => 'SPP', 'jumlah' => 1_000_000]);
    Keuangan::create(['cabang_id' => $this->bdg->id, 'tanggal' => now()->toDateString(), 'tipe' => 'masuk', 'kategori' => 'SPP', 'jumlah' => 7_777_000]);
});

afterEach(fn () => \Carbon\Carbon::setTestNow());

test('dashboard setiap role terbuka tanpa error', function (string $role) {
    $user = User::factory()->create([
        'role' => $role, 'cabang_id' => $this->cjr->id,
        'sekolah_id' => $role === 'admin_sekolah' ? $this->sekolah->id : null,
    ]);

    $this->actingAs($user)->get('/internal/dashboard')->assertOk();
})->with(['superadmin', 'admin', 'admin_cabang', 'admin_sekolah', 'bendahara', 'sekretaris', 'instruktur']);

test('dashboard superadmin menampilkan chart', function () {
    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->get('/internal/dashboard')
        ->assertOk()
        ->assertSee('data-grafik', false)
        ->assertSee('Arus kas')
        ->assertSee('Kas masuk per cabang');
});

test('bendahara hanya melihat kas cabangnya sendiri', function () {
    $bendahara = User::factory()->create(['role' => 'bendahara', 'cabang_id' => $this->cjr->id]);

    $this->actingAs($bendahara)->get('/internal/dashboard')
        ->assertOk()
        ->assertSee('1.000.000')
        ->assertDontSee('7.777.000')
        ->assertDontSee('8.777.000');
});

test('grafik arus kas menjumlah per bulan dan per cabang', function () {
    $semua = DataGrafik::arusKas();
    $cjr   = DataGrafik::arusKas($this->cjr->id);

    expect($semua['label'])->toHaveCount(6)
        ->and(end($semua['masuk']))->toBe(8_777_000)
        ->and(end($cjr['masuk']))->toBe(1_000_000)
        ->and(array_sum(array_slice($cjr['masuk'], 0, 5)))->toBe(0);
});

test('grafik kehadiran menghitung persen hadir dan mengosongkan bulan tanpa data', function () {
    $jadwal = Jadwal::create([
        'cabang_id' => $this->cjr->id, 'sekolah_id' => $this->sekolah->id, 'nama_kegiatan' => 'Robotik',
        'hari' => 'senin', 'jam_mulai' => '08:00', 'jam_selesai' => '09:00',
        'tanggal_mulai' => now()->toDateString(), 'tanggal_selesai' => now()->toDateString(),
    ]);
    foreach (['hadir', 'hadir', 'hadir', 'alfa'] as $i => $status) {
        $p = $i === 0 ? $this->peserta : Peserta::create(['sekolah_id' => $this->sekolah->id, 'nama' => "P{$i}", 'jenis_kelamin' => 'P']);
        Absensi::create(['jadwal_id' => $jadwal->id, 'peserta_id' => $p->id, 'tanggal' => now()->toDateString(), 'status' => $status]);
    }

    $hadir = DataGrafik::kehadiran($this->cjr->id);

    expect(end($hadir['persen']))->toBe(75.0)
        ->and($hadir['persen'][0])->toBeNull()
        ->and(DataGrafik::kehadiran($this->bdg->id)['persen'])->each->toBeNull();
});

/* ---------------- Filter periode ---------------- */

function bayar(int $sekolahId, int $bulan, int $tahun, string $status, int $pesertaId): void
{
    \App\Models\Pembayaran::create([
        'peserta_id' => $pesertaId, 'sekolah_id' => $sekolahId, 'jenis_peserta' => 'sekolah',
        'bulan' => $bulan, 'tahun' => $tahun,
        'jumlah' => 100_000, 'status' => $status,
    ]);
}

function periode(array $query): \App\Support\Periode
{
    return \App\Support\Periode::dariRequest(\Illuminate\Http\Request::create('/', 'GET', $query));
}

test('arus kas periode lampau tidak ikut menghitung transaksi setelah periode', function () {
    Keuangan::create(['cabang_id' => $this->cjr->id, 'tanggal' => '2026-11-10', 'tipe' => 'masuk', 'kategori' => 'SPP', 'jumlah' => 500_000]);

    $nov = DataGrafik::arusKas($this->cjr->id, null, periode(['bulan' => '11', 'tahun' => '2026']));

    expect(end($nov['label']))->toBe('Nov 2026')
        ->and(end($nov['masuk']))->toBe(500_000)
        ->and(array_sum($nov['masuk']))->toBe(500_000);
});

test('arus kas semua bulan menampilkan Januari sampai bulan ini dan menjumlah setiap bulan', function () {
    Keuangan::create(['cabang_id' => $this->cjr->id, 'tanggal' => '2026-02-10', 'tipe' => 'keluar', 'kategori' => 'Alat', 'jumlah' => 250_000]);
    Keuangan::create(['cabang_id' => $this->cjr->id, 'tanggal' => '2025-12-31', 'tipe' => 'masuk', 'kategori' => 'SPP', 'jumlah' => 999_000]);

    $tahun = DataGrafik::arusKas($this->cjr->id, null, periode(['bulan' => 'semua', 'tahun' => '2026']));

    expect($tahun['label'])->toHaveCount(12)
        ->and($tahun['label'][0])->toBe('Jan 2026')
        ->and($tahun['keluar'][1])->toBe(250_000)
        ->and(array_sum($tahun['masuk']))->toBe(1_000_000);
});

test('meter pembayaran dan kas per cabang mengikuti periode', function () {
    bayar($this->sekolah->id, 11, 2026, 'lunas', $this->peserta->id);
    bayar($this->sekolah->id, 12, 2026, 'belum', $this->peserta->id);
    bayar($this->sekolah->id, 3, 2026, 'lunas', $this->peserta->id);

    expect(DataGrafik::pembayaran(null, null, periode(['bulan' => '11', 'tahun' => '2026'])))
        ->lunas->toBe(1)->belum->toBe(0)
        ->and(DataGrafik::pembayaran(null, null, periode(['bulan' => 'semua', 'tahun' => '2026'])))
        ->lunas->toBe(2)->belum->toBe(1)
        ->and(DataGrafik::kasMasukPerCabang(periode(['bulan' => '11', 'tahun' => '2026']))['nilai'])->toBe([0, 0]);
});

test('card kas mengikuti bulan terpilih', function () {
    Keuangan::create(['cabang_id' => $this->cjr->id, 'tanggal' => '2026-11-10', 'tipe' => 'masuk', 'kategori' => 'SPP', 'jumlah' => 500_000]);
    $admin = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($admin)->get('/internal/dashboard?bulan=11&tahun=2026')
        ->assertOk()
        ->assertViewHas('uangMasuk', 500_000.0)
        ->assertSee('November 2026');

    $this->actingAs($admin)->get('/internal/dashboard?bulan=semua&tahun=2026')
        ->assertViewHas('uangMasuk', 9_277_000.0)
        ->assertSee('Januari–Desember 2026');
});

test('admin cabang tetap hanya melihat cabangnya pada periode terpilih', function () {
    Keuangan::create(['cabang_id' => $this->bdg->id, 'tanggal' => '2026-11-10', 'tipe' => 'masuk', 'kategori' => 'SPP', 'jumlah' => 3_333_000]);
    $admin = User::factory()->create(['role' => 'admin_cabang', 'cabang_id' => $this->cjr->id]);

    $this->actingAs($admin)->get('/internal/dashboard?bulan=semua&tahun=2026')
        ->assertViewHas('uangMasuk', 1_000_000.0)
        ->assertDontSee('3.333.000');
});

test('card pembayaran lunas dan belum mengikuti periode', function () {
    bayar($this->sekolah->id, 11, 2026, 'lunas', $this->peserta->id);
    bayar($this->sekolah->id, 12, 2026, 'belum', $this->peserta->id);
    $bendahara = User::factory()->create(['role' => 'bendahara', 'cabang_id' => $this->cjr->id]);

    $this->actingAs($bendahara)->get('/internal/dashboard?bulan=11&tahun=2026')
        ->assertViewHas('pembayaranLunas', 1)->assertViewHas('pembayaranBelum', 0);
    $this->actingAs($bendahara)->get('/internal/dashboard?bulan=semua&tahun=2026')
        ->assertViewHas('pembayaranLunas', 1)->assertViewHas('pembayaranBelum', 1);
});

test('filter periode tampil di dashboard yang punya data periodik', function (string $role) {
    $user = User::factory()->create([
        'role' => $role, 'cabang_id' => $this->cjr->id,
        'sekolah_id' => $role === 'admin_sekolah' ? $this->sekolah->id : null,
    ]);

    $this->actingAs($user)->get('/internal/dashboard?bulan=11&tahun=2026')
        ->assertOk()
        ->assertSee('data-filter-periode', false)
        ->assertSee('Bulan ini');
})->with(['superadmin', 'admin', 'admin_cabang', 'admin_sekolah', 'bendahara', 'sekretaris']);

test('filter periode tidak tampil di dashboard instruktur', function () {
    $this->actingAs(User::factory()->create(['role' => 'instruktur', 'cabang_id' => $this->cjr->id]))
        ->get('/internal/dashboard')->assertOk()->assertDontSee('data-filter-periode', false);
});

test('periode tidak valid di URL tidak membuat error', function () {
    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->get('/internal/dashboard?bulan=99&tahun=abc')
        ->assertOk()
        ->assertViewHas('uangMasuk', 8_777_000.0);
});
