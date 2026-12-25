<?php

use App\Models\Cabang;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Artisan;

beforeEach(fn () => $this->seed(PermissionSeeder::class));

test('marketing hanya punya akses konten-website', function () {
    expect(Permission::bawaan('marketing', 'konten-website'))->toBe([true, true, true, true])
        ->and(Permission::bawaan('marketing', 'keuangan'))->toBe([false, false, false, false])
        ->and(Permission::bawaan('marketing', 'aset'))->toBe([false, false, false, false])
        ->and(Permission::bawaan('admin_cabang', 'konten-website'))->toBe([false, false, false, false])
        ->and(Permission::bawaan('instruktur', 'konten-website'))->toBe([false, false, false, false])
        ->and(Permission::bawaan('superadmin', 'konten-website'))->toBe([true, true, true, true]);
});

test('akun marketing bisa dibuat dan membuka dashboard', function () {
    $m = User::factory()->create(['role' => 'marketing']);
    $this->actingAs($m)->get(route('dashboard'))->assertOk()->assertSee('Konten Website');
});

test('marketing ditolak di menu internal lain', function () {
    $m = User::factory()->create(['role' => 'marketing']);
    foreach (['keuangan.index', 'sekolah.index', 'users.index', 'jadwal.index', 'aset.index'] as $r) {
        $this->actingAs($m)->get(route($r))->assertForbidden();
    }
});

test('sidebar marketing tidak menampilkan menu lain', function () {
    $m = User::factory()->create(['role' => 'marketing']);
    $this->actingAs($m)->get(route('dashboard'))
        ->assertSee('Konten Website')->assertDontSee('Keuangan')->assertDontSee('Data Aset')->assertDontSee('Jadwal');
});

test('panel konten terbuka untuk marketing dan superadmin, tertutup untuk role lain', function () {
    $this->actingAs(User::factory()->create(['role' => 'marketing']))->get(route('konten.index'))->assertOk();
    $this->actingAs(User::factory()->create(['role' => 'superadmin']))->get(route('konten.index'))->assertOk();
    $cabang = Cabang::create(['nama_cabang' => 'CIANJUR', 'kode_cabang' => 'CJR001']);
    foreach (['admin_cabang', 'instruktur', 'bendahara', 'sekretaris'] as $role) {
        $u = User::factory()->create(['role' => $role, 'cabang_id' => $cabang->id]);
        $this->actingAs($u)->get(route('konten.index'))->assertForbidden();
    }
});

test('hanya superadmin yang bisa membuat akun marketing', function () {
    $cabang = Cabang::create(['nama_cabang' => 'CIANJUR', 'kode_cabang' => 'CJR001']);
    $adminCabang = User::factory()->create(['role' => 'admin_cabang', 'cabang_id' => $cabang->id]);
    $data = ['name' => 'Tim Marketing', 'username' => 'marketing1', 'email' => 'm1@contoh.test',
        'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'marketing'];

    $this->actingAs($adminCabang)->post(route('users.store'), $data);
    expect(User::where('username', 'marketing1')->exists())->toBeFalse();

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))->post(route('users.store'), $data);
    expect(User::where('username', 'marketing1')->value('role'))->toBe('marketing');
});

test('siapkan-produksi membuat izin marketing tanpa duplikat', function () {
    Artisan::call('myrobo:siapkan-produksi', ['--no-interaction' => true]);
    Artisan::call('myrobo:siapkan-produksi', ['--no-interaction' => true]);
    expect(Permission::where('role', 'marketing')->where('module', 'konten-website')->count())->toBe(1);
});
