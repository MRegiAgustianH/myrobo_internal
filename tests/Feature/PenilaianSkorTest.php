<?php

use App\Models\Cabang;
use App\Models\KomponenPenilaian;
use App\Models\NilaiRapor;
use App\Models\Peserta;
use App\Models\Rapor;
use App\Models\RaporTemplate;
use App\Models\RaporTugas;
use App\Models\Sekolah;
use App\Models\Semester;
use App\Models\User;
use App\Support\PenilaianRapor;
use Database\Seeders\PermissionSeeder;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->cjr = Cabang::create(['nama_cabang' => 'CIANJUR', 'kode_cabang' => 'CJR001']);
    $this->sekolah = Sekolah::create(['cabang_id' => $this->cjr->id, 'nama_sekolah' => 'SMP Kreatif', 'alamat' => '-', 'kontak' => '-', 'tgl_mulai_kerjasama' => now()]);
    $this->semester = Semester::create(['nama_semester' => 'I']);
    $this->materi = \App\Models\Materi::create(['nama_materi' => 'Maze Solving', 'status' => 'aktif']);
    $this->instruktur = User::factory()->create(['role' => 'instruktur', 'cabang_id' => $this->cjr->id]);
    $this->tugas = RaporTugas::create([
        'cabang_id' => $this->cjr->id, 'sekolah_id' => $this->sekolah->id, 'semester_id' => $this->semester->id,
        'materi_id' => $this->materi->id, 'instruktur_id' => $this->instruktur->id,
    ]);
    $this->peserta = Peserta::create(['sekolah_id' => $this->sekolah->id, 'nama' => 'Albian P Juanda', 'kelas' => '8C', 'jenis_kelamin' => 'L']);
    $this->rapor = Rapor::create([
        'rapor_tugas_id' => $this->tugas->id, 'sekolah_id' => $this->sekolah->id, 'peserta_id' => $this->peserta->id,
        'semester_id' => $this->semester->id, 'materi_id' => $this->materi->id, 'status' => 'draft',
    ]);
});

/** Skor persis seperti contoh rapor Albian: teknis 90,90,87,90 · karakter 90,90,87,87 */
function skorContoh(): array
{
    $nilai = ['teknis' => [90, 90, 87, 90], 'karakter' => [90, 90, 87, 87]];
    $isian = [];
    foreach (['teknis', 'karakter'] as $aspek) {
        foreach (KomponenPenilaian::where('aspek', $aspek)->urut()->get()->values() as $i => $k) {
            $isian[$k->id] = $nilai[$aspek][$i];
        }
    }

    return $isian;
}

test('komponen bawaan sesuai contoh: 4 teknis dan 4 karakter', function () {
    expect(KomponenPenilaian::where('aspek', 'teknis')->urut()->pluck('nama')->all())
        ->toBe(['Mekanika & Perakitan', 'Troubleshooting', 'Inovasi Desain', 'Pengoperasian Projek'])
        ->and(KomponenPenilaian::where('aspek', 'karakter')->urut()->pluck('nama')->all())
        ->toBe(['Komunikasi', 'Ketekunan (Resilience)', 'Kedisiplinan', 'Kemandirian']);
});

test('perhitungan sama persis dengan contoh: 89,25 · 88,50 · 88,87 (A)', function () {
    $rows = collect(skorContoh())->map(fn ($skor, $id) => ['aspek' => KomponenPenilaian::find($id)->aspek, 'skor' => $skor]);

    expect(PenilaianRapor::hitung($rows))->toBe([
        'teknis' => 89.25, 'karakter' => 88.5, 'akhir' => 88.87, 'predikat' => 'A',
    ])->and(PenilaianRapor::angka(88.5))->toBe('88,50');
});

test('nilai dipotong, bukan dibulatkan, dan predikat mengikuti batas', function () {
    expect(PenilaianRapor::potong(88.875))->toBe(88.87)
        ->and(PenilaianRapor::potong(89.2499999999))->toBe(89.25) // galat float tidak memotong ke bawah
        ->and(PenilaianRapor::predikat(86.0))->toBe('A')
        ->and(PenilaianRapor::predikat(85.99))->toBe('B')
        ->and(PenilaianRapor::predikat(71.0))->toBe('B')
        ->and(PenilaianRapor::predikat(70.99))->toBe('C')
        ->and(PenilaianRapor::predikat(60.0))->toBe('C')
        ->and(PenilaianRapor::predikat(59.99))->toBe('D');
});

test('instruktur mengisi skor, nilai akhir & predikat dihitung server', function () {
    $this->actingAs($this->instruktur)->post(route('instruktur.rapor.store', [$this->tugas, $this->peserta]), [
        'skor' => skorContoh(), 'kesimpulan' => 'Great effort, Albian!',
        'nilai_akhir' => 'C', // isian palsu dari form diabaikan
    ])->assertSessionHasNoErrors()->assertRedirect();

    $rapor = $this->rapor->fresh();
    expect($rapor)->format->toBe('skor')->nilai_angka->toBe(88.87)->nilai_akhir->toBe('A')->status->toBe('submitted')
        ->and($rapor->skors()->count())->toBe(8);
});

test('semua komponen wajib diisi 0–100', function () {
    $isian = skorContoh();
    $idPertama = array_key_first($isian);
    $isian[$idPertama] = 101;
    unset($isian[array_key_last($isian)]);

    $this->actingAs($this->instruktur)->post(route('instruktur.rapor.store', [$this->tugas, $this->peserta]), ['skor' => $isian])
        ->assertSessionHasErrors(["skor.{$idPertama}"]);

    expect($this->rapor->fresh()->skors()->count())->toBe(0);
});

test('rapor yang sudah disetujui tidak bisa ditimpa instruktur', function () {
    $this->rapor->update(['status' => 'approved']);

    $this->actingAs($this->instruktur)->post(route('instruktur.rapor.store', [$this->tugas, $this->peserta]), ['skor' => skorContoh()])
        ->assertForbidden();
});

test('form instruktur menampilkan komponen skor, bukan C/B/SB', function () {
    $this->actingAs($this->instruktur)->get(route('instruktur.rapor.edit', [$this->tugas, $this->peserta]))
        ->assertOk()
        ->assertSee('Troubleshooting')
        ->assertSee('Catatan instruktur')
        ->assertDontSee('Sangat Baik Semua');
});

test('PDF format baru memuat bagian-bagian seperti contoh', function () {
    PenilaianRapor::simpan($this->rapor, skorContoh());
    $this->rapor->update(['kesimpulan' => 'Great effort, Albian!']);
    $rapor = $this->rapor->fresh(['skors', 'peserta', 'semester', 'materiRef']);

    $html = view('admin.rapor.cetak', ['rapor' => $rapor, 'template' => RaporTemplate::untukRapor($rapor)])->render();

    expect($html)
        ->toContain('PENILAIAN EKSTRAKURIKULER ROBOTICS')
        ->toContain('Periode Semester 1 Tahun Ajaran')
        ->toContain('Albian P Juanda')->toContain('8C')->toContain('Maze Solving')
        ->toContain('ASPEK TEKNIS (HARD SKILLS)')->toContain('ASPEK KARAKTER (SOFT SKILLS)')
        ->toContain('Mekanika &amp; Perakitan')->toContain('Kemandirian')
        ->toContain('89,25')->toContain('88,50')->toContain('88,87')
        ->toContain('Great effort, Albian!')
        ->toContain('A ( 86 – 100 )')->toContain('B ( 71 – 85 )')->toContain('C ( 60 – 70 )');
});

test('rapor yang sudah dinilai tidak berubah saat komponen diedit', function () {
    PenilaianRapor::simpan($this->rapor, skorContoh());
    KomponenPenilaian::where('nama', 'Troubleshooting')->update(['nama' => 'Debugging']);

    expect($this->rapor->skors()->pluck('nama'))->toContain('Troubleshooting')->not->toContain('Debugging');
});

test('rapor format lama tetap dicetak dengan tampilan lama', function () {
    $kompetensi = \App\Models\Kompetensi::create(['materi_id' => $this->materi->id, 'nama_kompetensi' => 'Merakit']);
    $indikator = \App\Models\IndikatorKompetensi::create(['kompetensi_id' => $kompetensi->id, 'nama_indikator' => 'Memasang roda']);
    $this->rapor->forceFill(['format' => Rapor::FORMAT_KOMPETENSI, 'nilai_akhir' => 'B', 'materi' => 'Uraian lama', 'status' => 'approved'])->save();
    NilaiRapor::create(['rapor_id' => $this->rapor->id, 'indikator_kompetensi_id' => $indikator->id, 'nilai' => 'SB']);

    $admin = User::factory()->create(['role' => 'admin_cabang', 'cabang_id' => $this->cjr->id]);
    $this->actingAs($admin)->get(route('rapor.cetak', $this->rapor))->assertOk();

    $rapor = $this->rapor->fresh(['nilaiRapors.indikatorKompetensi.kompetensi', 'peserta', 'semester']);
    $html = view('admin.rapor.cetak-kompetensi', ['rapor' => $rapor, 'template' => RaporTemplate::untukRapor($rapor)])->render();
    expect($html)->toContain('Memasang roda')->toContain('Uraian lama');
});

test('halaman verifikasi menampilkan skor dan predikat', function () {
    PenilaianRapor::simpan($this->rapor, skorContoh());
    $this->rapor->update(['status' => 'submitted']);
    $admin = User::factory()->create(['role' => 'admin_cabang', 'cabang_id' => $this->cjr->id]);

    $this->actingAs($admin)->get(route('admin.rapor.verifikasi.show', $this->rapor))
        ->assertOk()->assertSee('88,87')->assertSee('Predikat')->assertSee('Komunikasi');
});

test('superadmin mengelola komponen; komponen yang sudah dipakai hanya dinonaktifkan', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($superadmin)->post(route('komponen-penilaian.store'), [
        'aspek' => 'teknis', 'nama' => 'Pemrograman', 'keterangan' => 'Menulis program robot', 'urutan' => 5,
    ])->assertSessionHasNoErrors();
    $baru = KomponenPenilaian::firstWhere('nama', 'Pemrograman');
    expect($baru->aktif)->toBeTrue();

    // belum dipakai → benar-benar dihapus
    $this->actingAs($superadmin)->delete(route('komponen-penilaian.destroy', $baru));
    expect(KomponenPenilaian::find($baru->id))->toBeNull();

    // sudah dipakai → dinonaktifkan
    PenilaianRapor::simpan($this->rapor, skorContoh());
    $dipakai = KomponenPenilaian::firstWhere('nama', 'Komunikasi');
    $this->actingAs($superadmin)->delete(route('komponen-penilaian.destroy', $dipakai));
    expect($dipakai->fresh()->aktif)->toBeFalse();
});

test('admin cabang tidak bisa mengubah daftar komponen', function () {
    $admin = User::factory()->create(['role' => 'admin_cabang', 'cabang_id' => $this->cjr->id]);

    $this->actingAs($admin)->post(route('komponen-penilaian.store'), [
        'aspek' => 'teknis', 'nama' => 'X', 'urutan' => 1,
    ])->assertForbidden();
});

test('pratinjau template memakai format skor', function () {
    $admin = User::factory()->create(['role' => 'admin_cabang', 'cabang_id' => $this->cjr->id]);

    $this->actingAs($admin)->get(route('rapor-template.pratinjau'))->assertOk();
    $this->actingAs($admin)->get(route('rapor-template.edit'))->assertOk()->assertSee('Komponen penilaian')->assertSee('Mekanika &amp; Perakitan', false);
});

test('halaman Manajemen Rapor sudah ditutup: rapor hanya lewat penugasan', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    foreach (['/rapor/manajemen', '/rapor/create', "/rapor/{$this->rapor->id}/edit", "/rapor/{$this->rapor->id}"] as $url) {
        $this->actingAs($superadmin)->get($url)->assertNotFound();
    }
    expect($this->actingAs($superadmin)->post('/internal/rapor', [])->status())->toBeIn([404, 405]);
    expect($this->actingAs($superadmin)->delete("/internal/rapor/{$this->rapor->id}")->status())->toBeIn([404, 405]);
    expect(Rapor::find($this->rapor->id))->not->toBeNull();

    // cetak tetap ada
    PenilaianRapor::simpan($this->rapor, skorContoh());
    $this->actingAs($superadmin)->get(route('rapor.cetak', $this->rapor))->assertOk();
});

test('PDF memakai watermark robot MyRobo, bisa dimatikan di template', function () {
    PenilaianRapor::simpan($this->rapor, skorContoh());
    $rapor = $this->rapor->fresh(['skors', 'peserta', 'semester']);

    $template = RaporTemplate::untukRapor($rapor);
    expect(view('admin.rapor.cetak', compact('rapor', 'template'))->render())->toContain('watermark-rapor.png');

    $template->tampilkan_watermark = false;
    expect(view('admin.rapor.cetak', compact('rapor', 'template'))->render())->not->toContain('watermark-rapor.png');
});
