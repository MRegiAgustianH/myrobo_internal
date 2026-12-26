<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;

// Laravel melewati pemeriksaan CSRF saat env = testing, jadi env diganti supaya 419 benar-benar terjadi.
beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->app['env'] = 'local';
});

test('login dari halaman basi kembali ke form login, bukan Page Expired', function () {
    $this->post('/internal/login', ['_token' => 'basi', 'username' => 'budi', 'password' => 'rahasia'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('sesi')
        ->assertSessionHasInput('username', 'budi')
        ->assertSessionMissing('_old_input.password');

    $this->get(route('login'))->assertOk()->assertSee('silakan login lagi')->assertSee('value="budi"', false);
});

test('login dari tab lama saat sudah masuk langsung ke dashboard', function () {
    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->post('/internal/login', ['_token' => 'basi', 'username' => 'x', 'password' => 'y'])
        ->assertRedirect(route('dashboard'));
});

test('form internal dengan sesi habis mengarah ke login', function () {
    $this->post('/internal/admin/materi', ['_token' => 'basi', 'nama_materi' => 'X'])
        ->assertRedirect(route('login'))->assertSessionHasErrors('sesi');
});

test('form internal dengan token basi saat masih login kembali ke halaman asal dengan pesan', function () {
    $this->actingAs(User::factory()->create(['role' => 'superadmin']));
    $this->from(route('admin.materi.index'))
        ->post('/internal/admin/materi', ['_token' => 'basi', 'nama_materi' => 'X'])
        ->assertRedirect(route('admin.materi.index'));
    $this->get(route('admin.materi.index'))->assertSee('Halaman sudah kedaluwarsa');
});

test('permintaan JSON tetap mendapat 419', function () {
    $this->postJson('/internal/login', ['_token' => 'basi'])->assertStatus(419);
});

test('halaman login tidak disimpan browser', function () {
    expect($this->get(route('login'))->headers->get('Cache-Control'))->toContain('no-store');
});
