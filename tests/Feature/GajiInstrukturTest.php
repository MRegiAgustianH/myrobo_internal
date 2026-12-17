<?php

use App\Models\AbsensiInstruktur;
use App\Models\Cabang;
use App\Models\Jadwal;
use App\Models\Keuangan;
use App\Models\Sekolah;
use App\Models\TarifGaji;
use App\Models\User;
use App\Support\HitungGaji;
use Database\Seeders\PermissionSeeder;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->cjr = Cabang::create(['nama_cabang' => 'CIANJUR', 'kode_cabang' => 'CJR001']);
    $this->bdg = Cabang::create(['nama_cabang' => 'BANDUNG', 'kode_cabang' => 'BDG001']);
    $this->sekolah = Sekolah::create([
        'cabang_id' => $this->cjr->id, 'nama_sekolah' => 'SD Kreatif', 'alamat' => '-', 'kontak' => '-',
        'tgl_mulai_kerjasama' => '2026-01-01',
    ]);
    TarifGaji::create(['cabang_id' => $this->cjr->id, 'jenis_jadwal' => 'sekolah', 'sekolah_id' => $this->sekolah->id, 'tarif' => 100_000]);

    $this->gina  = User::factory()->create(['role' => 'instruktur', 'cabang_id' => $this->cjr->id, 'name' => 'Gina']);
    $this->bagus = User::factory()->create(['role' => 'instruktur', 'cabang_id' => $this->cjr->id, 'name' => 'Bagus']);
    $this->admin = User::factory()->create(['role' => 'admin_cabang', 'cabang_id' => $this->cjr->id]);
});

function sesi(Sekolah $sekolah, string $tanggal, array $hadir, string $statusJadwal = 'aktif'): Jadwal
{
    $jadwal = Jadwal::create([
        'cabang_id' => $sekolah->cabang_id, 'sekolah_id' => $sekolah->id, 'jenis_jadwal' => 'sekolah',
        'nama_kegiatan' => 'Robotik', 'hari' => 'senin', 'jam_mulai' => '08:00', 'jam_selesai' => '09:00',
        'tanggal_mulai' => $tanggal, 'tanggal_selesai' => $tanggal, 'status' => $statusJadwal,
    ]);
    foreach ($hadir as $instruktur) {
        $jadwal->instrukturs()->attach($instruktur->id);
        AbsensiInstruktur::create(['jadwal_id' => $jadwal->id, 'instruktur_id' => $instruktur->id, 'tanggal' => $tanggal, 'status' => 'hadir']);
    }

    return $jadwal;
}

test('sesi dengan satu instruktur dibayar tarif penuh', function () {
    sesi($this->sekolah, '2026-11-03', [$this->gina]);

    expect(HitungGaji::untuk($this->gina, 11, 2026))
        ->total_gaji->toBe(100_000)->total_hadir->toBe(1)->sesi_dibagi->toBe(0);
});

test('sesi bersama dua instruktur dibagi rata', function () {
    sesi($this->sekolah, '2026-11-03', [$this->gina, $this->bagus]);
    sesi($this->sekolah, '2026-11-10', [$this->gina]);

    expect(HitungGaji::untuk($this->gina, 11, 2026))->total_gaji->toBe(150_000)->sesi_dibagi->toBe(1)
        ->and(HitungGaji::untuk($this->bagus, 11, 2026))->total_gaji->toBe(50_000);
});

test('instruktur yang ditugaskan tapi tidak hadir tidak ikut membagi tarif', function () {
    $jadwal = sesi($this->sekolah, '2026-11-03', [$this->gina]);
    $jadwal->instrukturs()->attach($this->bagus->id);
    AbsensiInstruktur::create(['jadwal_id' => $jadwal->id, 'instruktur_id' => $this->bagus->id, 'tanggal' => '2026-11-03', 'status' => 'sakit']);

    expect(HitungGaji::untuk($this->gina, 11, 2026)['total_gaji'])->toBe(100_000);
});

test('sesi dari jadwal yang dibatalkan tidak dibayar', function () {
    sesi($this->sekolah, '2026-11-03', [$this->gina], 'dibatalkan');

    expect(HitungGaji::untuk($this->gina, 11, 2026)['total_gaji'])->toBe(0);
});

test('bayar gaji mencatat kas keluar di cabang instruktur dan sesuai hitungan', function () {
    sesi($this->sekolah, '2026-11-03', [$this->gina, $this->bagus]);

    $this->actingAs($this->admin)->post(route('keuangan.gaji.bayar'), [
        'instruktur_id' => $this->gina->id, 'bulan' => 11, 'tahun' => 2026,
    ])->assertSessionHas('success');

    $kas = Keuangan::sole();
    expect($kas)->jumlah->toEqual(50_000)->cabang_id->toBe($this->cjr->id)->tipe->toBe('keluar');
});

test('gaji tidak bisa dibayar dua kali untuk periode yang sama', function () {
    sesi($this->sekolah, '2026-11-03', [$this->gina]);
    $bayar = fn () => $this->actingAs($this->admin)->post(route('keuangan.gaji.bayar'), [
        'instruktur_id' => $this->gina->id, 'bulan' => 11, 'tahun' => 2026,
    ]);

    $bayar()->assertSessionHas('success');
    $bayar()->assertSessionHas('error');

    expect(Keuangan::count())->toBe(1);
});

test('admin cabang tidak bisa melihat atau membayar instruktur cabang lain', function () {
    $instrukturBdg = User::factory()->create(['role' => 'instruktur', 'cabang_id' => $this->bdg->id, 'name' => 'Instruktur Bandung']);

    $this->actingAs($this->admin)->get(route('keuangan.gaji.instruktur', ['bulan' => 11, 'tahun' => 2026]))
        ->assertOk()->assertSee('Gina')->assertDontSee('Instruktur Bandung');

    $this->actingAs($this->admin)->post(route('keuangan.gaji.bayar'), [
        'instruktur_id' => $instrukturBdg->id, 'bulan' => 11, 'tahun' => 2026,
    ])->assertForbidden();
});

test('gaji tidak dibayar bila ada sesi yang tarifnya belum diatur', function () {
    $sekolahTanpaTarif = Sekolah::create([
        'cabang_id' => $this->cjr->id, 'nama_sekolah' => 'SD Baru', 'alamat' => '-', 'kontak' => '-', 'tgl_mulai_kerjasama' => '2026-01-01',
    ]);
    sesi($sekolahTanpaTarif, '2026-11-03', [$this->gina]);
    sesi($this->sekolah, '2026-11-04', [$this->gina]);

    $this->actingAs($this->admin)->post(route('keuangan.gaji.bayar'), [
        'instruktur_id' => $this->gina->id, 'bulan' => 11, 'tahun' => 2026,
    ])->assertSessionHas('error');

    expect(Keuangan::count())->toBe(0);
});

test('admin cabang melihat tombol Set Gaji dan sekolah yang tarifnya kosong', function () {
    $sekolahTanpaTarif = Sekolah::create([
        'cabang_id' => $this->cjr->id, 'nama_sekolah' => 'SD Tanpa Tarif', 'alamat' => '-', 'kontak' => '-', 'tgl_mulai_kerjasama' => '2026-01-01',
    ]);
    sesi($sekolahTanpaTarif, '2026-11-03', [$this->gina]);

    $this->actingAs($this->admin)->get(route('keuangan.gaji.instruktur', ['bulan' => 11, 'tahun' => 2026]))
        ->assertOk()
        ->assertSee('Set Gaji')
        ->assertSee('Set tarif SD Tanpa Tarif');
});

test('bendahara melihat penggajian tapi tidak bisa mengatur tarif', function () {
    $bendahara = User::factory()->create(['role' => 'bendahara', 'cabang_id' => $this->cjr->id]);

    $this->actingAs($bendahara)->get(route('keuangan.gaji.instruktur'))->assertOk()->assertDontSee('Set Gaji');
    $this->actingAs($bendahara)->post(route('tarif-gaji.quick-store'), [
        'jenis_jadwal' => 'sekolah', 'sekolah_id' => $this->sekolah->id, 'tarif' => 1,
    ])->assertForbidden();
});

test('mengatur tarif lalu gaji langsung terhitung', function () {
    $sekolahBaru = Sekolah::create([
        'cabang_id' => $this->cjr->id, 'nama_sekolah' => 'SD Baru', 'alamat' => '-', 'kontak' => '-', 'tgl_mulai_kerjasama' => '2026-01-01',
    ]);
    sesi($sekolahBaru, '2026-11-03', [$this->gina]);
    expect(HitungGaji::untuk($this->gina, 11, 2026)['tarif_valid'])->toBeFalse();

    $this->actingAs($this->admin)->post(route('tarif-gaji.quick-store'), [
        'jenis_jadwal' => 'sekolah', 'sekolah_id' => $sekolahBaru->id, 'tarif' => 80000,
    ])->assertSessionHasNoErrors();

    expect(TarifGaji::firstWhere('sekolah_id', $sekolahBaru->id)->cabang_id)->toBe($this->cjr->id)
        ->and(HitungGaji::untuk($this->gina, 11, 2026))->tarif_valid->toBeTrue()->total_gaji->toBe(80_000);
});

test('admin cabang tidak bisa mengatur tarif sekolah cabang lain', function () {
    $sekolahBdg = Sekolah::create([
        'cabang_id' => $this->bdg->id, 'nama_sekolah' => 'SD Bandung', 'alamat' => '-', 'kontak' => '-', 'tgl_mulai_kerjasama' => '2026-01-01',
    ]);

    $this->actingAs($this->admin)->post(route('tarif-gaji.quick-store'), [
        'jenis_jadwal' => 'sekolah', 'sekolah_id' => $sekolahBdg->id, 'tarif' => 999,
    ])->assertForbidden();

    expect(TarifGaji::where('sekolah_id', $sekolahBdg->id)->exists())->toBeFalse();
});

test('tarif sekolah wajib memilih sekolah', function () {
    $this->actingAs($this->admin)->post(route('tarif-gaji.quick-store'), ['jenis_jadwal' => 'sekolah', 'tarif' => 50000])
        ->assertSessionHasErrors('sekolah_id');
});
