<?php

// Perbaikan dari tinjauan akhir: XSS di JSON-LD, orientasi foto HP, dan unggahan besar di hosting.

use App\Models\Situs\Kompetisi;
use App\Models\Situs\Pengaturan;
use App\Models\User;
use App\Support\GambarKonten;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('public');
    $this->m = User::factory()->create(['role' => 'marketing']);
});

/** JPEG kecil (lebar 40, tinggi 20) dengan tag EXIF Orientation = 6 (perlu diputar 90 derajat searah jarum jam). */
function jpegBerorientasi(int $orientasi = 6): UploadedFile
{
    $gambar = imagecreatetruecolor(40, 20);
    ob_start();
    imagejpeg($gambar);
    $jpeg = ob_get_clean();

    $tiff = "II*\x00" . pack('V', 8) . pack('v', 1)
        . pack('v', 0x0112) . pack('v', 3) . pack('V', 1) . pack('v', $orientasi) . "\x00\x00"
        . pack('V', 0);
    $isi = "Exif\x00\x00" . $tiff;
    $app1 = "\xFF\xE1" . pack('n', strlen($isi) + 2) . $isi;

    $path = tempnam(sys_get_temp_dir(), 'exif') . '.jpg';
    file_put_contents($path, substr($jpeg, 0, 2) . $app1 . substr($jpeg, 2));

    return new UploadedFile($path, 'foto-hp.jpg', 'image/jpeg', null, true);
}

/** File PNG yang hanya berisi header, mengaku berukuran $w x $h piksel (tanpa memakan memori saat dibuat). */
function pngRaksasa(int $w, int $h): UploadedFile
{
    $ihdr = pack('NNCCCCC', $w, $h, 8, 2, 0, 0, 0);
    $chunk = fn ($tipe, $data) => pack('N', strlen($data)) . $tipe . $data . pack('N', crc32($tipe . $data));
    $path = tempnam(sys_get_temp_dir(), 'png') . '.png';
    file_put_contents($path, "\x89PNG\r\n\x1a\n" . $chunk('IHDR', $ihdr) . $chunk('IDAT', gzcompress('')) . $chunk('IEND', ''));

    return new UploadedFile($path, 'raksasa.png', 'image/png', null, true);
}

test('email berisi tag script tidak bisa menyisipkan skrip lewat JSON-LD beranda', function () {
    Pengaturan::simpan(['email' => '"</script><script>alert(1)</script>"@a.co']);
    $this->get('/')->assertOk()->assertDontSee('</script><script>alert(1)', false);
});

test('panel menolak email yang tidak lolos filter', function () {
    $this->actingAs($this->m)->put(route('konten.pengaturan.update'), ['email' => '"</script><script>alert(1)</script>"@a.co'])
        ->assertSessionHasErrors('email');
});

test('foto HP diputar sesuai tag EXIF orientation', function () {
    $path = GambarKonten::simpan(jpegBerorientasi(6), 'uji');
    [$w, $h] = getimagesize(Storage::disk('public')->path($path));
    expect([$w, $h])->toBe([20, 40]);
});

test('gambar dengan jumlah piksel berlebihan ditolak dengan pesan Indonesia sebelum diproses', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'mitra'), ['nama' => 'SDN 1', 'logo' => pngRaksasa(10000, 8000)])
        ->assertSessionHasErrors(['logo' => 'Logo terlalu besar (maksimal 40 megapiksel). Perkecil fotonya dulu.']);
});

test('pesan gambar lebih dari 10 MB berbahasa Indonesia', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'mitra'), [
        'nama' => 'SDN 1', 'logo' => UploadedFile::fake()->image('logo.jpg')->size(11000),
    ])->assertSessionHasErrors(['logo' => 'Logo maksimal 10 MB.']);
});

test('pesan format HEIC berbahasa Indonesia', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'mitra'), [
        'nama' => 'SDN 1', 'logo' => UploadedFile::fake()->create('logo.heic', 200, 'image/heic'),
    ])->assertSessionHasErrors(['logo' => 'Logo harus berupa gambar JPG, PNG, atau WebP.']);
});

test('unggah galeri dibatasi 10 foto sekali kirim', function () {
    $k = Kompetisi::create(['nama_id' => 'CROC 2026']);
    $foto = array_map(fn ($i) => UploadedFile::fake()->image("$i.jpg", 10, 10), range(1, 11));
    $this->actingAs($this->m)->post(route('konten.kompetisi.foto.store', $k), ['foto' => $foto])
        ->assertSessionHasErrors('foto');
    expect($k->foto()->count())->toBe(0);
});

test('kiriman melebihi batas server kembali ke form dengan pesan, bukan halaman error', function () {
    $this->actingAs($this->m)
        ->from(route('konten.daftar.index', 'mitra'))
        ->call('POST', route('konten.daftar.store', 'mitra'), [], [], [], ['CONTENT_LENGTH' => 50 * 1024 ** 4])
        ->assertRedirect(route('konten.daftar.index', 'mitra'))
        ->assertSessionHasErrors('unggahan');
});
