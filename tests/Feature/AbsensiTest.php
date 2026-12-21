<?php

use App\Models\Absensi;
use App\Models\Cabang;
use App\Models\Jadwal;
use App\Models\Peserta;
use App\Models\Sekolah;
use App\Models\User;
use Database\Seeders\PermissionSeeder;

beforeEach(function () {
    // jam tetap: jadwal "sedang berlangsung" dibuat dari jam sekarang ±1 jam, yang melewati tengah malam bila tes jalan pukul 23.xx
    \Carbon\Carbon::setTestNow('2026-12-20 10:00:00');
    // Hak akses persis seperti yang dipasang di production
    $this->seed(PermissionSeeder::class);

    $this->cjr = Cabang::create(['nama_cabang' => 'CIANJUR', 'kode_cabang' => 'CJR001']);
    $this->sekolah = Sekolah::create([
        'cabang_id' => $this->cjr->id, 'nama_sekolah' => 'SD Kreatif', 'alamat' => '-', 'kontak' => '-',
        'tgl_mulai_kerjasama' => now()->toDateString(),
    ]);
    $this->sekolahLain = Sekolah::create([
        'cabang_id' => $this->cjr->id, 'nama_sekolah' => 'SD Lain', 'alamat' => '-', 'kontak' => '-',
        'tgl_mulai_kerjasama' => now()->toDateString(),
    ]);
    $this->peserta = Peserta::create(['sekolah_id' => $this->sekolah->id, 'nama' => 'Budi', 'jenis_kelamin' => 'L']);
    $this->instruktur = User::factory()->create(['role' => 'instruktur', 'cabang_id' => $this->cjr->id]);

    // jadwal yang sedang berlangsung sekarang
    $this->jadwal = Jadwal::create([
        'cabang_id' => $this->cjr->id, 'sekolah_id' => $this->sekolah->id, 'jenis_jadwal' => 'sekolah',
        'nama_kegiatan' => 'Robotik', 'hari' => 'senin',
        'jam_mulai' => now()->subHour()->format('H:i:s'), 'jam_selesai' => now()->addHour()->format('H:i:s'),
        'tanggal_mulai' => now()->toDateString(), 'tanggal_selesai' => now()->toDateString(),
    ]);
});

afterEach(fn () => \Carbon\Carbon::setTestNow());

test('instruktur yang ditugaskan bisa mengisi absensi peserta', function () {
    $this->jadwal->instrukturs()->attach($this->instruktur->id);

    $this->actingAs($this->instruktur)
        ->post(route('absensi.store', $this->jadwal), [
            'absensi' => [$this->peserta->id => ['status' => 'hadir']],
        ])
        ->assertSessionHas('success');

    expect(Absensi::where('peserta_id', $this->peserta->id)->value('status'))->toBe('hadir');
});

test('instruktur yang tidak ditugaskan tidak bisa mengisi absensi jadwal itu', function () {
    $this->actingAs($this->instruktur)
        ->post(route('absensi.store', $this->jadwal), [
            'absensi' => [$this->peserta->id => ['status' => 'hadir']],
        ])
        ->assertForbidden();

    expect(Absensi::count())->toBe(0);
});

test('absensi tidak bisa diisi untuk peserta dari sekolah lain', function () {
    $this->jadwal->instrukturs()->attach($this->instruktur->id);
    $orangLain = Peserta::create(['sekolah_id' => $this->sekolahLain->id, 'nama' => 'Ani', 'jenis_kelamin' => 'P']);

    $this->actingAs($this->instruktur)->post(route('absensi.store', $this->jadwal), [
        'absensi' => [
            $this->peserta->id => ['status' => 'hadir'],
            $orangLain->id     => ['status' => 'hadir'],
        ],
    ]);

    expect(Absensi::pluck('peserta_id')->all())->toBe([$this->peserta->id]);
});
