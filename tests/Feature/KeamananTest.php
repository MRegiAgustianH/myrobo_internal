<?php

use App\Models\Cabang;
use App\Models\Jadwal;
use App\Models\Permission;
use App\Models\Peserta;
use App\Models\Sekolah;
use App\Models\User;
use Database\Seeders\PermissionSeeder;

/*
| Test keamanan: setiap test di sini mewakili satu celah yang pernah ada.
| Kalau salah satu gagal, berarti celah itu terbuka lagi.
*/

function buatCabang(string $kode): Cabang
{
    return Cabang::create(['nama_cabang' => $kode, 'kode_cabang' => $kode]);
}

function buatSekolah(Cabang $cabang, string $nama = 'Sekolah'): Sekolah
{
    return Sekolah::create([
        'cabang_id'           => $cabang->id,
        'nama_sekolah'        => $nama,
        'alamat'              => '-',
        'kontak'              => '-',
        'tgl_mulai_kerjasama' => now()->toDateString(),
    ]);
}

function buatUser(string $role, ?Cabang $cabang = null, ?Sekolah $sekolah = null): User
{
    return User::factory()->create([
        'role'       => $role,
        'cabang_id'  => $cabang?->id,
        'sekolah_id' => $sekolah?->id,
    ]);
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->cjr = buatCabang('CJR001');
    $this->bdg = buatCabang('BDG001');
    $this->sekolahCjr = buatSekolah($this->cjr, 'Sekolah Cianjur');
    $this->sekolahBdg = buatSekolah($this->bdg, 'Sekolah Bandung');
});

// ---------------------------------------------------------------- tamu (belum login)

test('tamu tidak bisa mengunduh rekap absensi', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with([
    'pdf'   => '/internal/absensi/rekap/export-pdf',
    'excel' => '/internal/absensi/rekap/export-excel',
    'filter'=> '/internal/rekap-absensi/filter',
]);

test('pendaftaran akun publik ditutup', function () {
    $this->get('/internal/register')->assertNotFound();
    $this->post('/internal/register', [
        'name' => 'Penyusup', 'username' => 'penyusup', 'email' => 'x@x.com',
        'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
    ])->assertNotFound();
    expect(User::where('username', 'penyusup')->exists())->toBeFalse();
});

// ---------------------------------------------------------------- instruktur

test('instruktur tidak bisa melihat data keuangan dan pembayaran', function (string $url) {
    $this->actingAs(buatUser('instruktur', $this->cjr))->get($url)->assertForbidden();
})->with([
    '/internal/pembayaran',
    '/internal/pembayaran/rekap',
    '/internal/pembayaran/rekap/export-pdf',
    '/internal/pembayaran/rekap/export-excel',
    '/internal/pembayaran/invoice',
]);

test('instruktur tidak bisa menambah atau menghapus modul materi', function () {
    $materi = \App\Models\Materi::create(['nama_materi' => 'Robotik']);
    $instruktur = buatUser('instruktur', $this->cjr);

    $this->actingAs($instruktur)
        ->post(route('materi.kompetensi.store', $materi), ['nama_kompetensi' => 'X'])
        ->assertForbidden();
    $this->actingAs($instruktur)
        ->post(route('materi.modul.store', $materi), [])
        ->assertForbidden();
});

test('instruktur tidak bisa mencetak rapor lewat jalur admin', function () {
    $instruktur = buatUser('instruktur', $this->cjr);
    $semester = \App\Models\Semester::create(['nama_semester' => 'I']);
    $peserta = Peserta::create(['sekolah_id' => $this->sekolahCjr->id, 'nama' => 'Anak', 'jenis_kelamin' => 'L']);
    $tugas = \App\Models\RaporTugas::create([
        'cabang_id' => $this->cjr->id, 'sekolah_id' => $this->sekolahCjr->id,
        'semester_id' => $semester->id, 'instruktur_id' => $instruktur->id,
    ]);
    $rapor = \App\Models\Rapor::create([
        'rapor_tugas_id' => $tugas->id, 'sekolah_id' => $this->sekolahCjr->id,
        'peserta_id' => $peserta->id, 'semester_id' => $semester->id,
    ]);

    $this->actingAs($instruktur)->get(route('rapor.cetak', $rapor))->assertForbidden();
});

test('instruktur tetap bisa mencetak rapor miliknya, tapi tidak milik instruktur lain', function () {
    $saya = buatUser('instruktur', $this->cjr);
    $lain = buatUser('instruktur', $this->cjr);
    $peserta = Peserta::create(['sekolah_id' => $this->sekolahCjr->id, 'nama' => 'Anak', 'jenis_kelamin' => 'L']);

    $buatRapor = function (User $instruktur) use ($peserta) {
        // satu tugas per sekolah per semester, jadi tiap rapor memakai semester sendiri
        $semester = \App\Models\Semester::create(['nama_semester' => 'I']);
        $tugas = \App\Models\RaporTugas::create([
            'cabang_id' => $this->cjr->id, 'sekolah_id' => $this->sekolahCjr->id,
            'semester_id' => $semester->id, 'instruktur_id' => $instruktur->id,
        ]);

        return \App\Models\Rapor::create([
            'rapor_tugas_id' => $tugas->id, 'sekolah_id' => $this->sekolahCjr->id,
            'peserta_id' => $peserta->id, 'semester_id' => $semester->id, 'status' => 'approved',
        ]);
    };

    $this->actingAs($saya)->get(route('instruktur.rapor.cetak', $buatRapor($saya)))->assertStatus(200);
    $this->actingAs($saya)->get(route('instruktur.rapor.cetak', $buatRapor($lain)))->assertForbidden();
});

test('instruktur tidak bisa membuka tugas rapor instruktur lain', function () {
    $saya = buatUser('instruktur', $this->cjr);
    $lain = buatUser('instruktur', $this->cjr);
    $semester = \App\Models\Semester::create(['nama_semester' => 'I']);
    $tugasLain = \App\Models\RaporTugas::create([
        'cabang_id' => $this->cjr->id, 'sekolah_id' => $this->sekolahCjr->id,
        'semester_id' => $semester->id, 'instruktur_id' => $lain->id,
    ]);

    $this->actingAs($saya)->get(route('instruktur.rapor-tugas.show', $tugasLain))->assertForbidden();
});

// ---------------------------------------------------------------- admin cabang

test('admin cabang tidak bisa mengelola cabang dan hak akses', function () {
    $admin = buatUser('admin_cabang', $this->cjr);

    $this->actingAs($admin)->get('/internal/cabang')->assertForbidden();
    $this->actingAs($admin)->get('/internal/permissions')->assertForbidden();
    $this->actingAs($admin)->put('/internal/permissions', [])->assertForbidden();
});

test('admin cabang tidak bisa mengubah akun superadmin', function () {
    $superadmin = buatUser('superadmin');
    $admin = buatUser('admin_cabang', $this->cjr);

    $this->actingAs($admin)->put(route('users.update', $superadmin), [
        'name' => 'x', 'username' => $superadmin->username, 'email' => $superadmin->email,
        'role' => 'instruktur', 'password' => 'diambilalih',
    ])->assertForbidden();

    expect($superadmin->fresh()->role)->toBe('superadmin');
});

test('admin cabang tidak bisa menghapus superadmin', function () {
    $superadmin = buatUser('superadmin');
    $admin = buatUser('admin_cabang', $this->cjr);

    $this->actingAs($admin)->delete(route('users.destroy', $superadmin))->assertForbidden();
    expect(User::find($superadmin->id))->not->toBeNull();
});

test('admin cabang tidak bisa mengubah user cabang lain', function () {
    $adminCjr = buatUser('admin_cabang', $this->cjr);
    $instrukturBdg = buatUser('instruktur', $this->bdg);

    $this->actingAs($adminCjr)->put(route('users.update', $instrukturBdg), [
        'name' => 'x', 'username' => $instrukturBdg->username, 'email' => $instrukturBdg->email,
        'role' => 'instruktur',
    ])->assertForbidden();
});

test('admin cabang tidak bisa memindahkan user ke cabang lain', function () {
    $adminCjr = buatUser('admin_cabang', $this->cjr);
    $instrukturCjr = buatUser('instruktur', $this->cjr);

    $this->actingAs($adminCjr)->put(route('users.update', $instrukturCjr), [
        'name' => 'x', 'username' => $instrukturCjr->username, 'email' => $instrukturCjr->email,
        'role' => 'instruktur', 'cabang_id' => $this->bdg->id,
    ]);

    expect($instrukturCjr->fresh()->cabang_id)->toBe($this->cjr->id);
});

test('admin cabang tidak bisa membuka data sekolah cabang lain', function () {
    $adminCjr = buatUser('admin_cabang', $this->cjr);

    $this->actingAs($adminCjr)->get(route('sekolah.peserta.index', $this->sekolahBdg))->assertForbidden();
    $this->actingAs($adminCjr)->delete(route('sekolah.destroy', $this->sekolahBdg))->assertForbidden();
    expect(Sekolah::find($this->sekolahBdg->id))->not->toBeNull();
});

test('admin cabang tetap bisa membuka data sekolah cabangnya sendiri', function () {
    $adminCjr = buatUser('admin_cabang', $this->cjr);

    $this->actingAs($adminCjr)->get(route('sekolah.peserta.index', $this->sekolahCjr))->assertOk();
});

// ---------------------------------------------------------------- admin sekolah

test('admin sekolah tidak bisa mengunduh absensi sekolah lain', function () {
    $adminSekolah = buatUser('admin_sekolah', $this->cjr, $this->sekolahCjr);

    $this->actingAs($adminSekolah)
        ->get('/internal/absensi/rekap/export-pdf?sekolah_id=' . $this->sekolahBdg->id)
        ->assertForbidden();
});

test('admin sekolah tidak bisa mencetak invoice sekolah lain', function () {
    $adminSekolah = buatUser('admin_sekolah', $this->cjr, $this->sekolahCjr);

    $this->actingAs($adminSekolah)
        ->get('/internal/pembayaran/invoice/pdf?jenis_peserta=sekolah&mode=bulanan&bulan=1&tahun=2026&sekolah_id=' . $this->sekolahBdg->id)
        ->assertForbidden();
});

// ---------------------------------------------------------------- hak akses

test('role tanpa baris hak akses ditolak, bukan diizinkan', function () {
    Permission::where('role', 'bendahara')->where('module', 'keuangan')->delete();
    $bendahara = buatUser('bendahara', $this->cjr);

    $this->actingAs($bendahara)->get('/internal/keuangan')->assertForbidden();
});

test('admin lama tetap punya akses penuh setelah migrasi', function () {
    $admin = buatUser('admin', $this->cjr);

    $this->actingAs($admin)->get('/internal/keuangan')->assertOk();
    $this->actingAs($admin)->get('/internal/users')->assertOk();
});

test('admin lama bisa disunting tanpa harus mengganti role', function () {
    $superadmin = buatUser('superadmin');
    $adminLama = buatUser('admin', $this->cjr);

    $this->actingAs($superadmin)->put(route('users.update', $adminLama), [
        'name' => 'Nama Baru', 'username' => $adminLama->username, 'email' => $adminLama->email,
        'role' => 'admin', 'cabang_id' => $this->cjr->id,
    ])->assertSessionHasNoErrors();

    expect($adminLama->fresh())->name->toBe('Nama Baru')->role->toBe('admin');
});

// ---------------------------------------------------------------- login

test('login dikunci setelah 5 kali salah password', function () {
    $user = buatUser('instruktur', $this->cjr);

    foreach (range(1, 5) as $_) {
        $this->post('/internal/login', ['username' => $user->username, 'password' => 'salah']);
    }

    $this->post('/internal/login', ['username' => $user->username, 'password' => 'password'])
        ->assertSessionHasErrors('username');
    $this->assertGuest();
});

// ---------------------------------------------------------------- seeder

test('seeder data contoh menolak jalan di production', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(\Database\Seeders\DatabaseSeeder::class)->__invoke())
        ->toThrow(RuntimeException::class, 'tidak boleh dijalankan di production');
    expect(fn () => app(\Database\Seeders\UserSeeder::class)->__invoke())
        ->toThrow(RuntimeException::class, 'tidak boleh dijalankan di production');

    expect(User::where('email', 'superadmin@myrobo.id')->exists())->toBeFalse();
});
