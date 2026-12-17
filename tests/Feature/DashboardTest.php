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

test('dashboard setiap role terbuka tanpa error', function (string $role) {
    $user = User::factory()->create([
        'role' => $role, 'cabang_id' => $this->cjr->id,
        'sekolah_id' => $role === 'admin_sekolah' ? $this->sekolah->id : null,
    ]);

    $this->actingAs($user)->get('/dashboard')->assertOk();
})->with(['superadmin', 'admin', 'admin_cabang', 'admin_sekolah', 'bendahara', 'sekretaris', 'instruktur']);

test('dashboard superadmin menampilkan chart', function () {
    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('data-grafik', false)
        ->assertSee('Arus kas 6 bulan terakhir')
        ->assertSee('Kas masuk per cabang');
});

test('bendahara hanya melihat kas cabangnya sendiri', function () {
    $bendahara = User::factory()->create(['role' => 'bendahara', 'cabang_id' => $this->cjr->id]);

    $this->actingAs($bendahara)->get('/dashboard')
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
