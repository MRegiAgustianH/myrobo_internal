<?php

use App\Models\Cabang;
use App\Models\IndikatorKompetensi;
use App\Models\Kompetensi;
use App\Models\Materi;
use App\Models\MateriModul;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('public');
    $cabang = Cabang::create(['nama_cabang' => 'CJR', 'kode_cabang' => 'CJR001']);
    $this->pengguna = fn (string $role) => User::factory()->create([
        'role' => $role, 'cabang_id' => $role === 'superadmin' ? null : $cabang->id,
    ]);
    $this->materi = Materi::create(['nama_materi' => 'Robotik', 'status' => 'aktif']);
    $this->modul = fn () => MateriModul::create([
        'materi_id' => $this->materi->id, 'judul_modul' => 'Modul "A"/1', 'urutan' => 1, 'status' => 'aktif',
        'file_pdf' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')->store('materi/1', 'public'),
    ]);
});

test('superadmin mengelola materi sampai tuntas', function () {
    $this->actingAs(($this->pengguna)('superadmin'));

    $this->post(route('admin.materi.store'), ['nama_materi' => 'IoT', 'status' => 'aktif'])->assertRedirect();
    $iot = Materi::firstWhere('nama_materi', 'IoT');
    $this->put(route('admin.materi.update', $iot), ['nama_materi' => 'IoT 2', 'status' => 'nonaktif'])->assertRedirect();
    expect($iot->fresh()->nama_materi)->toBe('IoT 2');
    $this->delete(route('admin.materi.destroy', $iot))->assertRedirect();
    expect($iot->fresh())->toBeNull();
});

test('superadmin mengelola modul sampai tuntas', function () {
    $this->actingAs(($this->pengguna)('superadmin'));
    $pdf = fn () => UploadedFile::fake()->create('modul.pdf', 100, 'application/pdf');

    $this->post(route('materi.modul.store', $this->materi), [
        'judul_modul' => 'Dasar', 'urutan' => 1, 'status' => 'aktif', 'file_pdf' => $pdf(),
    ])->assertRedirect()->assertSessionHasNoErrors();
    $modul = MateriModul::sole();
    $lama = $modul->file_pdf;
    Storage::disk('public')->assertExists($lama);

    $this->put(route('materi.modul.update', $modul), [
        'judul_modul' => 'Dasar 2', 'urutan' => 2, 'status' => 'aktif', 'file_pdf' => $pdf(),
    ])->assertSessionHasNoErrors();
    $modul->refresh();
    expect($modul->judul_modul)->toBe('Dasar 2');
    Storage::disk('public')->assertMissing($lama)->assertExists($modul->file_pdf);

    $this->delete(route('materi.modul.destroy', $modul))->assertRedirect();
    Storage::disk('public')->assertMissing($modul->file_pdf);
    expect(MateriModul::count())->toBe(0);
});

test('tombol di halaman materi mengikuti hak akses', function (string $role, bool $tambah, bool $hapus) {
    $modul = ($this->modul)();
    $k = Kompetensi::create(['materi_id' => $this->materi->id, 'nama_kompetensi' => 'K1']);
    IndikatorKompetensi::create(['kompetensi_id' => $k->id, 'nama_indikator' => 'I1']);
    $this->actingAs(($this->pengguna)($role));

    foreach ([
        'Tambah Materi'     => route('admin.materi.index'),
        'Tambah Modul'      => route('materi.modul.index', $this->materi),
        'Tambah Kompetensi' => route('materi.kompetensi.index', $this->materi),
        'Tambah Indikator'  => route('materi.kompetensi.indikator.index', [$this->materi, $k]),
    ] as $tombol => $url) {
        $res = $this->get($url)->assertOk();
        expect(str_contains($res->content(), 'onclick="openCreateModal()"'))->toBe($tambah, "$role: $tombol");
        expect(str_contains($res->content(), 'data-aksi="ubah"'))->toBe($tambah, "$role: ubah di $url");
        expect(str_contains($res->content(), 'data-aksi="hapus"'))->toBe($hapus, "$role: hapus di $url");
    }

    $this->get(route('materi.modul.index', $this->materi))
        ->assertSee(route('materi.modul.preview', $modul))->assertSee(route('materi.modul.download', $modul));
    $this->get(route('materi.modul.preview', $modul))->assertOk();
    $this->get(route('materi.modul.download', $modul))->assertOk();
})->with([
    'superadmin'   => ['superadmin', true, true],
    'admin'        => ['admin', true, true],
    'admin cabang' => ['admin_cabang', true, false],
    'sekretaris'   => ['sekretaris', false, false],
    'instruktur'   => ['instruktur', false, false],
]);

test('alamat ubah di JavaScript cocok dengan rute', function () {
    $this->actingAs(($this->pengguna)('superadmin'));
    $dasar = '${window.INTERNAL_BASE}/admin/materi/';
    $this->get(route('admin.materi.index'))->assertSee($dasar . '${data.id}', false);
    $this->get(route('materi.modul.index', $this->materi))->assertSee($dasar . 'modul/${data.id}', false);
});

test('modul hanya terbuka bila hak akses baca materi diberikan', function () {
    Permission::where(['role' => 'instruktur', 'module' => 'materi'])->update(['can_read' => false]);
    $modul = ($this->modul)();
    $this->actingAs(($this->pengguna)('instruktur'));
    $this->get(route('materi.modul.index', $this->materi))->assertForbidden();
    $this->get(route('materi.modul.download', $modul))->assertForbidden();
    $this->get(route('materi.modul.preview', $modul))->assertForbidden();
    $this->get(route('materi.kompetensi.index', $this->materi))->assertForbidden();
});

test('materi yang masih punya modul tidak terhapus dan pesannya tampil', function () {
    $modul = ($this->modul)();
    $this->actingAs(($this->pengguna)('superadmin'));
    $this->from(route('admin.materi.index'))->delete(route('admin.materi.destroy', $this->materi));
    expect($this->materi->fresh())->not->toBeNull();
    Storage::disk('public')->assertExists($modul->file_pdf);
    $this->get(route('admin.materi.index'))->assertSee('Materi tidak dapat dihapus');
});

test('kesalahan isian tampil di halaman modul', function () {
    $this->actingAs(($this->pengguna)('superadmin'));
    $this->from(route('materi.modul.index', $this->materi))
        ->post(route('materi.modul.store', $this->materi), ['judul_modul' => 'X', 'urutan' => 1, 'status' => 'aktif'])
        ->assertSessionHasErrors('file_pdf');
    $this->get(route('materi.modul.index', $this->materi))->assertSee('File PDF wajib dipilih');
});
