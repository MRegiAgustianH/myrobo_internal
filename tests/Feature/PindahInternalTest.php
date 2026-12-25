<?php

use App\Models\User;
use Illuminate\Support\Facades\File;

test('rute internal berada di bawah /internal', function () {
    expect(route('login', absolute: false))->toBe('/internal/login')
        ->and(route('dashboard', absolute: false))->toBe('/internal/dashboard');
});

test('beranda publik tampil tanpa login', function () {
    $this->get('/')->assertOk();
    $this->get('/en')->assertOk();
});

test('/internal mengarah ke dashboard', function () {
    $this->get('/internal')->assertRedirect('/internal/dashboard');
});

test('alamat lama GET dialihkan permanen dengan query utuh', function () {
    $this->get('/dashboard?bulan=11&tahun=2026')
        ->assertStatus(301)->assertRedirect('/internal/dashboard?bulan=11&tahun=2026');
    $this->get('/login')->assertStatus(301)->assertRedirect('/internal/login');
    $this->get('/jadwal/5/edit-tidak-ada')->assertNotFound();
});

test('POST ke alamat lama tidak dialihkan', function () {
    $this->post('/login', [])->assertNotFound();
});

test('alamat yang tidak ada tetap 404', function () {
    $this->get('/tidak-ada-halaman-ini')->assertNotFound();
});

test('tidak ada alamat internal yang ditulis langsung di view dan js', function () {
    // alamat berawalan / selain aset statis harus lewat route() atau window.INTERNAL_BASE
    $pola = '#[`\'"]/(?!storage/|images/|build/|internal\b)[a-z][a-z0-9_-]+[/`\'"?$]#';
    $temuan = collect(File::allFiles([resource_path('views'), resource_path('js')]))
        ->filter(fn ($f) => preg_match($pola, $f->getContents()))
        ->map(fn ($f) => $f->getRelativePathname())->values()->all();
    expect($temuan)->toBe([]);
});

test('setelah login diarahkan ke /internal/dashboard', function () {
    $user = User::factory()->create(['password' => bcrypt('rahasia123')]);
    $this->post(route('login'), ['username' => $user->username, 'password' => 'rahasia123'])
        ->assertRedirect('/internal/dashboard');
});

test('url() di view tidak menunjuk alamat internal tanpa awalan /internal', function () {
    // url('aset') akan menghasilkan /aset (alamat lama): form PUT/DELETE ke sana gagal
    $pola = "#url\(\s*['\"](?!/?['\"]|/?internal\b|https?:)[^'\"]+['\"]#";
    $temuan = collect(File::allFiles([resource_path('views')]))
        ->filter(fn ($f) => preg_match($pola, $f->getContents()))
        ->map(fn ($f) => $f->getRelativePathname())->values()->all();
    expect($temuan)->toBe([]);
});
