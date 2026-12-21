<?php

use App\Models\Absensi;
use App\Models\Cabang;
use App\Models\Jadwal;
use App\Models\Peserta;
use App\Models\Sekolah;
use App\Models\User;
use Database\Seeders\PermissionSeeder;

/*
| Skenario: satu sesi diajar dua instruktur (Gina & Bagus) yang mengisi absensi peserta bersamaan.
*/

beforeEach(function () {
    // jam tetap: jadwal "sedang berlangsung" dibuat dari jam sekarang ±1 jam, yang melewati tengah malam bila tes jalan pukul 23.xx
    \Carbon\Carbon::setTestNow('2026-12-20 10:00:00');
    $this->seed(PermissionSeeder::class);
    $this->cjr = Cabang::create(['nama_cabang' => 'CIANJUR', 'kode_cabang' => 'CJR001']);
    $this->sekolah = Sekolah::create([
        'cabang_id' => $this->cjr->id, 'nama_sekolah' => 'SD Kreatif', 'alamat' => '-', 'kontak' => '-', 'tgl_mulai_kerjasama' => now(),
    ]);
    $this->budi  = Peserta::create(['sekolah_id' => $this->sekolah->id, 'nama' => 'Budi', 'jenis_kelamin' => 'L', 'status' => 'aktif']);
    $this->citra = Peserta::create(['sekolah_id' => $this->sekolah->id, 'nama' => 'Citra', 'jenis_kelamin' => 'P', 'status' => 'aktif']);
    $this->dewi  = Peserta::create(['sekolah_id' => $this->sekolah->id, 'nama' => 'Dewi', 'jenis_kelamin' => 'P', 'status' => 'aktif']);

    $this->gina  = User::factory()->create(['role' => 'instruktur', 'cabang_id' => $this->cjr->id, 'name' => 'Gina']);
    $this->bagus = User::factory()->create(['role' => 'instruktur', 'cabang_id' => $this->cjr->id, 'name' => 'Bagus']);

    $this->jadwal = Jadwal::create([
        'cabang_id' => $this->cjr->id, 'sekolah_id' => $this->sekolah->id, 'jenis_jadwal' => 'sekolah',
        'nama_kegiatan' => 'Robotik', 'hari' => 'senin',
        'jam_mulai' => now()->subHour()->format('H:i:s'), 'jam_selesai' => now()->addHour()->format('H:i:s'),
        'tanggal_mulai' => now()->toDateString(), 'tanggal_selesai' => now()->toDateString(),
    ]);
    $this->jadwal->instrukturs()->attach([$this->gina->id, $this->bagus->id]);

    $this->simpan = fn (User $u, array $isian) => $this->actingAs($u)
        ->postJson(route('absensi.langsung.simpan', $this->jadwal), $isian);
});

afterEach(fn () => \Carbon\Carbon::setTestNow());

function statusDi(Peserta $p): ?string
{
    return Absensi::where('peserta_id', $p->id)->value('status');
}

test('dua instruktur mengisi peserta berbeda bersamaan tanpa saling menimpa', function () {
    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'status' => 'hadir'])->assertOk();
    ($this->simpan)($this->bagus, ['id' => $this->citra->id, 'status' => 'sakit'])->assertOk();

    expect(statusDi($this->budi))->toBe('hadir')
        ->and(statusDi($this->citra))->toBe('sakit')
        ->and(statusDi($this->dewi))->toBeNull(); // belum diisi, BUKAN otomatis alfa
});

test('mengubah status tidak menghapus keterangan yang diisi instruktur lain', function () {
    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'status' => 'izin'])->assertOk();
    ($this->simpan)($this->bagus, ['id' => $this->budi->id, 'keterangan' => 'acara keluarga'])->assertOk();
    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'status' => 'sakit'])->assertOk();

    $a = Absensi::sole();
    expect($a->status)->toBe('sakit')->and($a->keterangan)->toBe('acara keluarga');
});

test('setiap baris mencatat siapa yang terakhir mengisi', function () {
    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'status' => 'hadir']);
    expect(Absensi::sole()->diisi_oleh)->toBe($this->gina->id);

    ($this->simpan)($this->bagus, ['id' => $this->budi->id, 'status' => 'alfa'])
        ->assertJsonPath('baris.oleh', 'Bagus')
        ->assertJsonPath('baris.status', 'alfa');
    expect(Absensi::sole()->diisi_oleh)->toBe($this->bagus->id);
});

test('halaman instruktur lain melihat perubahan lewat sinkronisasi', function () {
    // keduanya membuka halaman (halaman memanggil endpoint data secara berkala)
    $this->actingAs($this->bagus)->getJson(route('absensi.langsung.data', $this->jadwal))->assertOk();
    $this->actingAs($this->gina)->getJson(route('absensi.langsung.data', $this->jadwal))->assertOk();
    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'status' => 'hadir']);

    $this->actingAs($this->bagus)->getJson(route('absensi.langsung.data', $this->jadwal))
        ->assertOk()
        ->assertJsonPath('baris.0.id', $this->budi->id)
        ->assertJsonPath('baris.0.status', 'hadir')
        ->assertJsonPath('baris.0.oleh', 'Gina')
        ->assertJsonPath('pembuka', ['Gina'])            // Gina juga sedang membuka halaman
        ->assertJsonCount(2, 'instruktur');
});

test('klik status yang sama lagi membatalkan isian', function () {
    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'status' => 'hadir']);
    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'status' => null])->assertOk();

    expect(Absensi::count())->toBe(0);
});

test('tandai sisanya alfa hanya mengisi peserta yang belum diisi', function () {
    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'status' => 'hadir']);

    $this->actingAs($this->bagus)->postJson(route('absensi.langsung.sisa-alfa', $this->jadwal))
        ->assertOk()->assertJsonPath('jumlah', 2);

    expect(statusDi($this->budi))->toBe('hadir')
        ->and(statusDi($this->citra))->toBe('alfa')
        ->and(statusDi($this->dewi))->toBe('alfa');
});

test('keterangan tidak bisa diisi sebelum status dipilih', function () {
    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'keterangan' => 'x'])->assertStatus(422);
    expect(Absensi::count())->toBe(0);
});

test('peserta dari sekolah lain ditolak', function () {
    $lain = Sekolah::create(['cabang_id' => $this->cjr->id, 'nama_sekolah' => 'SD Lain', 'alamat' => '-', 'kontak' => '-', 'tgl_mulai_kerjasama' => now()]);
    $ani = Peserta::create(['sekolah_id' => $lain->id, 'nama' => 'Ani', 'jenis_kelamin' => 'P', 'status' => 'aktif']);

    ($this->simpan)($this->gina, ['id' => $ani->id, 'status' => 'hadir'])->assertStatus(422);
    expect(Absensi::count())->toBe(0);
});

test('instruktur yang tidak ditugaskan di jadwal ini ditolak', function () {
    $lain = User::factory()->create(['role' => 'instruktur', 'cabang_id' => $this->cjr->id]);

    ($this->simpan)($lain, ['id' => $this->budi->id, 'status' => 'hadir'])->assertForbidden();
    $this->actingAs($lain)->getJson(route('absensi.langsung.data', $this->jadwal))->assertForbidden();
});

test('instruktur tidak bisa mengisi di luar jam pelajaran, admin tetap bisa mengoreksi', function () {
    $this->jadwal->update(['jam_mulai' => '00:00:00', 'jam_selesai' => '00:00:01']);

    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'status' => 'hadir'])->assertForbidden();

    $admin = User::factory()->create(['role' => 'admin_cabang', 'cabang_id' => $this->cjr->id]);
    ($this->simpan)($admin, ['id' => $this->budi->id, 'status' => 'hadir'])->assertOk();
});

test('form lama: peserta yang tidak dicentang tidak lagi ditimpa menjadi alfa', function () {
    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'status' => 'hadir']);

    // Bagus membuka halaman sebelum Gina menyimpan, lalu hanya mencentang Citra
    $this->actingAs($this->bagus)->post(route('absensi.store', $this->jadwal), [
        'absensi' => [
            $this->budi->id  => ['__present' => 1],
            $this->citra->id => ['__present' => 1, 'status' => 'hadir'],
        ],
    ]);

    expect(statusDi($this->budi))->toBe('hadir')->and(statusDi($this->citra))->toBe('hadir');
});

test('setelah menyimpan absensi instruktur, absensi peserta tetap bisa diisi', function () {
    $this->actingAs($this->gina)
        ->post(route('instruktur.absensi.store', $this->jadwal), ['status' => 'hadir'])
        ->assertSessionHas('success');

    // halaman dimuat ulang setelah simpan: bagian peserta tidak boleh terkunci
    $this->actingAs($this->gina)->get(route('absensi.index', $this->jadwal))
        ->assertOk()
        ->assertSee('boleh: true', false);
    $this->actingAs($this->gina)->getJson(route('absensi.langsung.data', $this->jadwal))
        ->assertJsonPath('boleh', true);
    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'status' => 'hadir'])->assertOk();
});

test('migrasi membetulkan hak akses absensi instruktur dari seeder lama', function () {
    \App\Models\Permission::where('role', 'instruktur')->where('module', 'absensi')->update(['can_create' => false]);
    $this->actingAs($this->gina)->get(route('absensi.index', $this->jadwal))
        ->assertSee('belum diberi izin mengisi absensi peserta'); // pesan yang jelas, bukan "hanya admin"

    (require database_path('migrations/2026_12_17_000000_perbaiki_hak_akses_absensi_instruktur.php'))->up();

    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'status' => 'hadir'])->assertOk();
});

test('halaman absensi terbuka dan memuat status awal', function () {
    ($this->simpan)($this->gina, ['id' => $this->budi->id, 'status' => 'hadir']);

    $this->actingAs($this->bagus)->get(route('absensi.index', $this->jadwal))
        ->assertOk()
        ->assertSee('Absensi peserta')
        ->assertSee('Instruktur sesi ini');
});
