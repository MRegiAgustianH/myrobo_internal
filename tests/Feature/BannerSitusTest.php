<?php

use App\Models\Situs\Pengaturan;
use App\Models\User;
use App\Support\KontenSitus;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('public');
    $this->actingAs(User::factory()->create(['role' => 'marketing']));
    $this->simpan = fn (array $isi) => $this->put(route('konten.pengaturan.update'), $isi);
    $this->berkas = fn () => collect(Storage::disk('public')->allFiles('situs/banner'));
});

test('banner unggahan dibuat tiga versi dan tampil di beranda, tentang kami, dan kepala halaman', function () {
    ($this->simpan)(['banner' => UploadedFile::fake()->image('Banner Baru.jpg', 2400, 1600)])->assertSessionHasNoErrors();

    $banner = KontenSitus::banner();
    expect($banner['bawaan'])->toBeFalse();
    expect(($this->berkas)())->toHaveCount(3);
    foreach (['besar' => [1920, 960], 'kecil' => [960, 480], 'buram' => [960, 480]] as $versi => $ukuran) {
        $path = str($banner[$versi])->after('/storage/')->toString();
        expect(array_slice(getimagesizefromstring(Storage::disk('public')->get($path)), 0, 2))->toBe($ukuran);
    }

    foreach (['/', '/tentang-kami', '/en'] as $url) {
        $this->get($url)->assertOk()->assertSee($banner['besar'], false)->assertSee($banner['kecil'], false)
            ->assertDontSee('images/situs/banner-1920')->assertDontSee('assets/banner-1920');
    }
    $this->get('/kursus')->assertOk()->assertSee('--banner-buram', false)->assertSee($banner['buram'], false);
    $this->get(route('konten.pengaturan.edit'))->assertOk()->assertSee($banner['kecil'], false)->assertSee('Kembali ke banner bawaan');
});

test('mengganti banner menghapus berkas lama, menyimpan isian lain tidak mengubah banner', function () {
    ($this->simpan)(['banner' => UploadedFile::fake()->image('a.png', 1920, 960)]);
    $lama = ($this->berkas)();

    ($this->simpan)(['hero_slogan_id' => 'slogan baru'])->assertSessionHasNoErrors();
    expect(($this->berkas)()->all())->toBe($lama->all());

    ($this->simpan)(['banner' => UploadedFile::fake()->image('b.jpg', 1920, 960)]);
    expect(($this->berkas)())->toHaveCount(3)->and(($this->berkas)()->intersect($lama))->toBeEmpty();
});

test('kembali ke banner bawaan menghapus unggahan', function () {
    ($this->simpan)(['banner' => UploadedFile::fake()->image('a.jpg', 1920, 960)]);
    ($this->simpan)(['hapus_banner' => '1'])->assertSessionHasNoErrors();

    expect(($this->berkas)())->toBeEmpty()->and(KontenSitus::banner()['bawaan'])->toBeTrue();
    $this->get('/')->assertOk()->assertSee('banner-1920', false)->assertDontSee('--banner-buram', false);
    $this->get(route('konten.pengaturan.edit'))->assertDontSee('Kembali ke banner bawaan');
});

test('banner terlalu kecil atau bukan gambar ditolak dan banner lama tetap', function () {
    ($this->simpan)(['banner' => UploadedFile::fake()->image('a.jpg', 1920, 960)]);
    $lama = Pengaturan::ambil('banner');

    ($this->simpan)(['banner' => UploadedFile::fake()->image('kecil.jpg', 800, 400)])
        ->assertSessionHasErrors(['banner' => 'Gambar banner terlalu kecil. Ukurannya minimal 1200 × 600 piksel.']);
    ($this->simpan)(['banner' => UploadedFile::fake()->create('banner.pdf', 100, 'application/pdf')])->assertSessionHasErrors('banner');

    expect(Pengaturan::ambil('banner'))->toBe($lama)->and(($this->berkas)())->toHaveCount(3);
});

test('berkas banner yang hilang dari server jatuh ke banner bawaan', function () {
    Pengaturan::simpan(['banner' => 'situs/banner/hilang.webp']);
    expect(KontenSitus::banner()['bawaan'])->toBeTrue();
    $this->get('/')->assertOk();
});
