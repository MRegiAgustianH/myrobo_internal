<?php

use App\Models\Cabang;
use App\Models\Peserta;
use App\Models\Rapor;
use App\Models\RaporTemplate;
use App\Models\RaporTugas;
use App\Models\Sekolah;
use App\Models\Semester;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->cjr = Cabang::create(['nama_cabang' => 'CIANJUR', 'kode_cabang' => 'CJR001']);
    $this->bdg = Cabang::create(['nama_cabang' => 'BANDUNG', 'kode_cabang' => 'BDG001']);
    $this->superadmin = User::factory()->create(['role' => 'superadmin']);
    $this->adminBdg = User::factory()->create(['role' => 'admin_cabang', 'cabang_id' => $this->bdg->id]);
});

function isianTemplate(array $ubah = []): array
{
    return array_merge([
        'judul' => 'RAPOR ROBOTIK', 'warna' => '#123456', 'ukuran_kertas' => 'F4', 'tampilkan_logo_sekolah' => '1',
        'tampilkan_watermark' => '1', 'tampilkan_predikat' => '1',
        'label_level' => 'Level', 'label_aspek_teknis' => 'TEKNIS', 'label_aspek_karakter' => 'KARAKTER',
        'label_hasil' => 'HASIL', 'label_kesimpulan' => 'Catatan',
        'kota' => 'Bandung', 'nama_penandatangan' => 'Rina Bandung', 'jabatan_penandatangan' => 'Kepala Cabang',
    ], $ubah);
}

function htmlRapor(Rapor $rapor): string
{
    return view('admin.rapor.cetak', ['rapor' => $rapor, 'template' => RaporTemplate::untukRapor($rapor)])->render();
}

function raporDiCabang(Cabang $cabang): Rapor
{
    $sekolah = Sekolah::create(['cabang_id' => $cabang->id, 'nama_sekolah' => 'SD ' . $cabang->kode_cabang, 'alamat' => '-', 'kontak' => '-', 'tgl_mulai_kerjasama' => now()]);
    $semester = Semester::create(['nama_semester' => 'I']);
    $instruktur = User::factory()->create(['role' => 'instruktur', 'cabang_id' => $cabang->id]);
    $tugas = RaporTugas::create(['cabang_id' => $cabang->id, 'sekolah_id' => $sekolah->id, 'semester_id' => $semester->id, 'instruktur_id' => $instruktur->id]);
    $peserta = Peserta::create(['sekolah_id' => $sekolah->id, 'nama' => 'Budi', 'jenis_kelamin' => 'L']);

    return Rapor::create(['rapor_tugas_id' => $tugas->id, 'sekolah_id' => $sekolah->id, 'peserta_id' => $peserta->id, 'semester_id' => $semester->id, 'status' => 'approved']);
}

test('tanpa template, rapor memakai format penilaian baru sesuai contoh', function () {
    $html = htmlRapor(raporDiCabang($this->cjr));

    expect($html)->toContain('PENILAIAN EKSTRAKURIKULER ROBOTICS')
        ->toContain('#d9d9d9')->toContain('210mm 297mm')->toContain('Kategori Predikat')
        ->not->toContain('Gina Sunandar'); // contoh format baru tanpa tanda tangan
});

test('rapor memakai template cabangnya sendiri', function () {
    $this->actingAs($this->adminBdg)->put(route('rapor-template.update'), isianTemplate())->assertSessionHasNoErrors();

    $htmlBdg = htmlRapor(raporDiCabang($this->bdg));
    expect($htmlBdg)->toContain('RAPOR ROBOTIK')->toContain('Rina Bandung')->toContain('Kepala Cabang')
        ->toContain('#123456')->toContain('210mm 330mm');

    // cabang lain tidak terpengaruh
    expect(htmlRapor(raporDiCabang($this->cjr)))->toContain('PENILAIAN EKSTRAKURIKULER ROBOTICS')->not->toContain('Rina Bandung');
});

test('cabang tanpa template memakai template bawaan buatan superadmin', function () {
    $this->actingAs($this->superadmin)
        ->put(route('rapor-template.update'), isianTemplate(['cabang_id' => '', 'nama_penandatangan' => 'Direktur MyRobo']))
        ->assertSessionHasNoErrors();

    expect(RaporTemplate::sole()->cabang_id)->toBeNull()
        ->and(htmlRapor(raporDiCabang($this->cjr)))->toContain('Direktur MyRobo');
});

test('admin cabang tidak bisa mengubah template cabang lain atau template bawaan', function () {
    $this->actingAs($this->adminBdg)->put(route('rapor-template.update'), isianTemplate(['cabang_id' => $this->cjr->id]));
    $this->actingAs($this->adminBdg)->put(route('rapor-template.update'), isianTemplate(['cabang_id' => '']));

    // kedua percobaan tetap tersimpan ke cabang Bandung miliknya sendiri
    expect(RaporTemplate::pluck('cabang_id')->all())->toBe([$this->bdg->id]);
});

test('unggah tanda tangan dan logo, lalu hapus', function () {
    Storage::fake('public');

    $this->actingAs($this->adminBdg)->put(route('rapor-template.update'), isianTemplate([
        'ttd_file' => UploadedFile::fake()->image('ttd.png', 300, 120),
        'logo_kanan_file' => UploadedFile::fake()->image('logo.png', 200, 200),
    ]))->assertSessionHasNoErrors();

    $t = RaporTemplate::sole();
    Storage::disk('public')->assertExists([$t->ttd, $t->logo_kanan]);

    $lama = $t->ttd;
    $this->actingAs($this->adminBdg)->put(route('rapor-template.update'), isianTemplate(['hapus_ttd' => '1']));
    expect($t->fresh()->ttd)->toBeNull();
    Storage::disk('public')->assertMissing($lama);
});

test('validasi isian template', function () {
    $this->actingAs($this->adminBdg)->put(route('rapor-template.update'), isianTemplate([
        'judul' => '', 'warna' => 'merah', 'ukuran_kertas' => 'A3',
        'ttd_file' => UploadedFile::fake()->create('ttd.pdf', 10, 'application/pdf'),
    ]))->assertSessionHasErrors(['judul', 'warna', 'ukuran_kertas', 'ttd_file']);

    expect(RaporTemplate::count())->toBe(0);
});

test('pratinjau menghasilkan PDF', function () {
    $res = $this->actingAs($this->adminBdg)->get(route('rapor-template.pratinjau'))->assertOk();

    expect($res->headers->get('content-type'))->toContain('application/pdf');
});

test('halaman template terbuka untuk admin cabang, sekretaris, dan superadmin', function () {
    $sekretaris = User::factory()->create(['role' => 'sekretaris', 'cabang_id' => $this->cjr->id]);

    $this->actingAs($this->adminBdg)->get(route('rapor-template.edit'))->assertOk()->assertSee('belum punya template sendiri');
    $this->actingAs($sekretaris)->get(route('rapor-template.edit'))->assertOk();
    $this->actingAs($this->superadmin)->get(route('rapor-template.edit', ['cabang_id' => $this->bdg->id]))->assertOk()->assertSee('Cabang BANDUNG');
});

test('role lain tidak bisa membuka template rapor', function (string $role) {
    $user = User::factory()->create(['role' => $role, 'cabang_id' => $this->cjr->id]);
    $this->actingAs($user)->get(route('rapor-template.edit'))->assertForbidden();
})->with(['instruktur', 'bendahara', 'admin_sekolah', 'academic_development']);

test('tahun ajaran mengikuti semester, bukan sekadar tahun sekarang', function () {
    expect(RaporTemplate::tahunAjaran(Carbon::parse('2026-12-15')))->toBe('2026 – 2027')
        ->and(RaporTemplate::tahunAjaran(Carbon::parse('2027-03-10')))->toBe('2026 – 2027')
        ->and(RaporTemplate::tahunAjaran(Carbon::parse('2027-07-01')))->toBe('2027 – 2028');
});

// ================================================================ integrasi materi & penugasan

function materi(string $nama): \App\Models\Materi
{
    return \App\Models\Materi::create(['nama_materi' => $nama, 'status' => 'aktif']);
}

test('template per materi dipakai otomatis, dengan urutan cadangan yang benar', function () {
    $scratch = materi('Scratch Programming');
    $maze = materi('Maze Solving');

    $this->actingAs($this->superadmin)->put(route('rapor-template.update'), isianTemplate(['cabang_id' => '', 'judul' => 'UMUM']));
    $this->actingAs($this->superadmin)->put(route('rapor-template.update'), isianTemplate(['cabang_id' => '', 'materi_id' => $scratch->id, 'judul' => 'LAPORAN CODING']));
    $this->actingAs($this->adminBdg)->put(route('rapor-template.update'), isianTemplate(['materi_id' => $scratch->id, 'judul' => 'CODING BANDUNG']));

    expect(RaporTemplate::untuk($this->bdg->id, $scratch->id)->judul)->toBe('CODING BANDUNG') // cabang + materi
        ->and(RaporTemplate::untuk($this->cjr->id, $scratch->id)->judul)->toBe('LAPORAN CODING') // materi semua cabang
        ->and(RaporTemplate::untuk($this->cjr->id, $maze->id)->judul)->toBe('UMUM');              // bawaan
});

test('penugasan rapor wajib memilih materi dan materinya ikut ke semua rapor kelas', function () {
    $maze = materi('Maze Solving');
    $sekolah = Sekolah::create(['cabang_id' => $this->bdg->id, 'nama_sekolah' => 'SD B', 'alamat' => '-', 'kontak' => '-', 'tgl_mulai_kerjasama' => now()]);
    Peserta::create(['sekolah_id' => $sekolah->id, 'nama' => 'A', 'jenis_kelamin' => 'L']);
    Peserta::create(['sekolah_id' => $sekolah->id, 'nama' => 'B', 'jenis_kelamin' => 'P']);
    $semester = Semester::create(['nama_semester' => 'I']);
    $instruktur = User::factory()->create(['role' => 'instruktur', 'cabang_id' => $this->bdg->id]);
    $isian = ['sekolah_id' => $sekolah->id, 'semester_id' => $semester->id, 'instruktur_id' => $instruktur->id];

    $this->actingAs($this->adminBdg)->post(route('admin.rapor-tugas.store'), $isian)->assertSessionHasErrors('materi_id');

    $this->actingAs($this->adminBdg)->post(route('admin.rapor-tugas.store'), $isian + ['materi_id' => $maze->id])->assertSessionHasNoErrors();

    expect(RaporTugas::sole()->materi_id)->toBe($maze->id)
        ->and(Rapor::pluck('materi_id')->unique()->all())->toBe([$maze->id]);
});

test('instruktur tidak bisa mengganti materi yang ditetapkan penugasan', function () {
    $maze = materi('Maze Solving');
    $iot = materi('IOT Basics');
    $rapor = raporDiCabang($this->bdg);
    $tugas = $rapor->tugas;
    $tugas->update(['materi_id' => $maze->id]);
    $kompetensi = \App\Models\Kompetensi::create(['materi_id' => $maze->id, 'nama_kompetensi' => 'Merakit']);
    $indikator = \App\Models\IndikatorKompetensi::create(['kompetensi_id' => $kompetensi->id, 'nama_indikator' => 'Memasang']);
    $rapor->update(['status' => 'draft']);

    $this->actingAs($tugas->instruktur)->get(route('instruktur.rapor.edit', [$tugas, $rapor->peserta]))
        ->assertOk()->assertSee('Ditetapkan di penugasan rapor')->assertSee('Mekanika &amp; Perakitan', false);

    $this->actingAs($tugas->instruktur)->post(route('instruktur.rapor.store', [$tugas, $rapor->peserta]), [
        'materi_id' => $iot->id, 'skor' => skorPenuh(90),
    ])->assertSessionHasNoErrors();

    expect($rapor->fresh()->materi_id)->toBe($maze->id);
});

test('materi penugasan bisa diganti sebelum ada rapor dinilai, lalu terkunci', function () {
    $maze = materi('Maze Solving');
    $iot = materi('IOT Basics');
    $rapor = raporDiCabang($this->bdg);
    $tugas = $rapor->tugas;
    $tugas->update(['materi_id' => $maze->id]);
    $rapor->update(['status' => 'draft', 'materi_id' => $maze->id]);
    $ubah = fn ($materi) => $this->actingAs($this->adminBdg)->put(route('admin.rapor-tugas.update', $tugas), [
        'instruktur_id' => $tugas->instruktur_id, 'materi_id' => $materi->id,
    ]);

    $ubah($iot)->assertSessionHasNoErrors();
    expect($tugas->fresh()->materi_id)->toBe($iot->id)->and($rapor->fresh()->materi_id)->toBe($iot->id);

    $rapor->update(['status' => 'submitted']);
    $ubah($maze)->assertSessionHasErrors('materi_id');
    expect($tugas->fresh()->materi_id)->toBe($iot->id);
});

test('rapor PDF menampilkan materi dan template sesuai materinya', function () {
    $scratch = materi('Scratch Programming');
    $this->actingAs($this->adminBdg)->put(route('rapor-template.update'), isianTemplate([
        'materi_id' => $scratch->id, 'judul' => 'LAPORAN CODING', 'nama_ekstrakurikuler' => 'Coding',
    ]));
    $rapor = raporDiCabang($this->bdg);
    $rapor->tugas->update(['materi_id' => $scratch->id]);
    $rapor->update(['materi_id' => $scratch->id]);

    expect(htmlRapor($rapor->fresh()))->toContain('LAPORAN CODING')->toContain('Level')->toContain('Scratch Programming');
});

test('halaman template punya pilihan materi, daftar template, dan pratinjau tersemat', function () {
    $scratch = materi('Scratch Programming');
    $this->actingAs($this->adminBdg)->put(route('rapor-template.update'), isianTemplate(['materi_id' => $scratch->id]));

    $this->actingAs($this->adminBdg)->get(route('rapor-template.edit', ['materi_id' => $scratch->id]))
        ->assertOk()
        ->assertSee('Semua materi')
        ->assertSee('Template yang sudah diatur')
        ->assertSee('<iframe', false)
        ->assertSee(route('rapor-template.pratinjau', ['materi_id' => $scratch->id]), false)
        ->assertSee('Hapus template ini');

    $this->actingAs($this->adminBdg)->get(route('rapor-template.pratinjau', ['materi_id' => $scratch->id]))->assertOk();
});

test('menghapus template materi membuat rapor kembali ke template cabang', function () {
    $scratch = materi('Scratch Programming');
    $this->actingAs($this->adminBdg)->put(route('rapor-template.update'), isianTemplate(['judul' => 'CABANG']));
    $this->actingAs($this->adminBdg)->put(route('rapor-template.update'), isianTemplate(['materi_id' => $scratch->id, 'judul' => 'MATERI']));

    $this->actingAs($this->adminBdg)->delete(route('rapor-template.destroy'), ['materi_id' => $scratch->id])
        ->assertSessionHas('success');

    expect(RaporTemplate::untuk($this->bdg->id, $scratch->id)->judul)->toBe('CABANG');
});

test('halaman ubah penugasan terbuka, termasuk yang punya deadline', function () {
    $rapor = raporDiCabang($this->bdg);
    $rapor->tugas->update(['deadline' => '2026-12-31']);

    $this->actingAs($this->superadmin)->get(route('admin.rapor-tugas.edit', $rapor->tugas))
        ->assertOk()->assertSee('value="2026-12-31"', false);
    $this->actingAs($this->superadmin)->get(route('admin.rapor-tugas.show', $rapor->tugas))
        ->assertOk()->assertSee('31 Dec 2026');
});

/** Skor yang sama untuk semua komponen aktif. */
function skorPenuh(int $nilai): array
{
    return \App\Models\KomponenPenilaian::aktif()->pluck('id')->mapWithKeys(fn ($id) => [$id => $nilai])->all();
}
