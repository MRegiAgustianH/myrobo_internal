<?php

use App\Models\ActivityLog;
use App\Models\Aset;
use App\Models\Cabang;
use App\Models\User;
use Database\Seeders\PermissionSeeder;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->cjr = Cabang::create(['nama_cabang' => 'CIANJUR', 'kode_cabang' => 'CJR001']);
    $this->bdg = Cabang::create(['nama_cabang' => 'BANDUNG', 'kode_cabang' => 'BDG001']);
    $this->manajer = User::factory()->create(['role' => 'academic_development', 'cabang_id' => $this->cjr->id]);
});

function dataAset(array $ubah = []): array
{
    return array_merge([
        'kategori' => 'Kit Robotik', 'nama' => 'Arduino Uno R3', 'spesifikasi' => 'ATmega328P, kabel USB',
        'tahun_pembelian' => 2025, 'harga' => 150000, 'kondisi' => 'baik', 'jumlah' => 12,
    ], $ubah);
}

test('academic development bisa menambah aset dan total harga dihitung otomatis', function () {
    $this->actingAs($this->manajer)->post(route('aset.store'), dataAset())->assertSessionHasNoErrors();

    $aset = Aset::sole();
    expect($aset->total_harga)->toBe(1_800_000)
        ->and($aset->cabang_id)->toBe($this->cjr->id)
        ->and($aset->kode_aset)->toBe('AST-CJR001-2025-0001');
});

test('kode aset otomatis bertambah dan kode manual harus unik', function () {
    $this->actingAs($this->manajer)->post(route('aset.store'), dataAset());
    $this->actingAs($this->manajer)->post(route('aset.store'), dataAset());
    expect(Aset::pluck('kode_aset')->all())->toBe(['AST-CJR001-2025-0001', 'AST-CJR001-2025-0002']);

    $this->actingAs($this->manajer)->post(route('aset.store'), dataAset(['kode_aset' => 'AST-CJR001-2025-0001']))
        ->assertSessionHasErrors('kode_aset');
});

test('mengubah harga atau jumlah ikut mengubah total harga', function () {
    $this->actingAs($this->manajer)->post(route('aset.store'), dataAset());
    $aset = Aset::sole();

    $this->actingAs($this->manajer)->put(route('aset.update', $aset), dataAset(['jumlah' => 10, 'kondisi' => 'rusak']))
        ->assertSessionHasNoErrors();

    expect($aset->fresh())->total_harga->toBe(1_500_000)->kondisi->toBe('rusak');
});

test('validasi isian aset', function () {
    $this->actingAs($this->manajer)
        ->post(route('aset.store'), dataAset(['harga' => -1, 'jumlah' => 0, 'kondisi' => 'hilang', 'nama' => '']))
        ->assertSessionHasErrors(['harga', 'jumlah', 'kondisi', 'nama']);

    expect(Aset::count())->toBe(0);
});

test('academic development tidak bisa menyentuh aset cabang lain', function () {
    $asetBdg = Aset::create(dataAset(['cabang_id' => $this->bdg->id, 'kode_aset' => 'BDG-1']));

    $this->actingAs($this->manajer)->put(route('aset.update', $asetBdg), dataAset())->assertForbidden();
    $this->actingAs($this->manajer)->delete(route('aset.destroy', $asetBdg))->assertForbidden();
    $this->actingAs($this->manajer)->get(route('aset.index'))->assertOk()->assertDontSee('BDG-1');
});

test('academic development tidak bisa memindahkan aset ke cabang lain', function () {
    $this->actingAs($this->manajer)->post(route('aset.store'), dataAset(['cabang_id' => $this->bdg->id]));

    expect(Aset::sole()->cabang_id)->toBe($this->cjr->id);
});

test('academic development hanya bisa membuka dashboard dan data aset', function () {
    $this->actingAs($this->manajer)->get('/internal/dashboard')->assertOk()->assertSee('Nilai aset per kategori');
    $this->actingAs($this->manajer)->get(route('aset.index'))->assertOk();

    $sekolah = \App\Models\Sekolah::create([
        'cabang_id' => $this->cjr->id, 'nama_sekolah' => 'SD', 'alamat' => '-', 'kontak' => '-', 'tgl_mulai_kerjasama' => now(),
    ]);
    $materi = \App\Models\Materi::create(['nama_materi' => 'Robotik']);

    foreach (['/internal/pembayaran', '/internal/keuangan', '/internal/users', '/internal/sekolah', '/internal/rekap-absensi/filter', '/internal/log-aktivitas', '/internal/jadwal'] as $url) {
        $this->actingAs($this->manajer)->get($url)->assertForbidden();
    }
});

test('role lain tidak bisa membuka data aset', function (string $role) {
    $user = User::factory()->create(['role' => $role, 'cabang_id' => $this->cjr->id]);
    $this->actingAs($user)->get(route('aset.index'))->assertForbidden();
})->with(['instruktur', 'bendahara', 'sekretaris', 'admin_sekolah']);

test('admin cabang dan superadmin bisa melihat data aset', function () {
    Aset::create(dataAset(['cabang_id' => $this->cjr->id, 'kode_aset' => 'CJR-1']));
    Aset::create(dataAset(['cabang_id' => $this->bdg->id, 'kode_aset' => 'BDG-1']));

    $this->actingAs(User::factory()->create(['role' => 'admin_cabang', 'cabang_id' => $this->cjr->id]))
        ->get(route('aset.index'))->assertOk()->assertSee('CJR-1')->assertDontSee('BDG-1');

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->get(route('aset.index'))->assertOk()->assertSee('CJR-1')->assertSee('BDG-1');
});

test('admin cabang tidak bisa menghapus aset (hanya academic development & superadmin)', function () {
    $aset = Aset::create(dataAset(['cabang_id' => $this->cjr->id, 'kode_aset' => 'CJR-1']));

    $this->actingAs(User::factory()->create(['role' => 'admin_cabang', 'cabang_id' => $this->cjr->id]))
        ->delete(route('aset.destroy', $aset))->assertForbidden();

    $this->actingAs($this->manajer)->delete(route('aset.destroy', $aset))->assertRedirect();
    expect(Aset::count())->toBe(0);
});

test('perubahan aset tercatat di log aktivitas', function () {
    $this->actingAs($this->manajer)->post(route('aset.store'), dataAset());
    $aset = Aset::sole();
    $this->actingAs($this->manajer)->put(route('aset.update', $aset), dataAset(['kondisi' => 'rusak']));

    $log = ActivityLog::where('kategori', 'inventaris')->where('aksi', 'diubah')->sole();
    expect($log->perubahan['kondisi'])->toEqual(['dari' => 'baik', 'ke' => 'rusak'])
        ->and($log->user_id)->toBe($this->manajer->id);
});

test('superadmin bisa membuat akun academic development', function () {
    $this->actingAs(User::factory()->create(['role' => 'superadmin']))->post(route('users.store'), [
        'name' => 'Rina', 'username' => 'rina', 'email' => 'rina@myrobo.id',
        'role' => 'academic_development', 'cabang_id' => $this->cjr->id, 'password' => 'rahasia123',
    ])->assertSessionHasNoErrors();

    expect(User::firstWhere('username', 'rina')->role)->toBe('academic_development');
});
