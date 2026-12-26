<?php

use App\Models\Situs\Faq;
use App\Models\Situs\Juara;
use App\Models\Situs\Kompetisi;
use App\Models\Situs\KompetisiFoto;
use App\Models\Situs\Pengaturan;
use App\Support\GambarKonten;
use App\Support\KontenSitus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('teks EN kosong jatuh ke ID', function () {
    $f = Faq::create(['pertanyaan_id' => 'Usia berapa?', 'pertanyaan_en' => '  ', 'jawaban_id' => '6 tahun', 'urutan' => 1, 'tampil' => true]);
    expect($f->teks('pertanyaan', 'en'))->toBe('Usia berapa?')
        ->and($f->teks('pertanyaan', 'id'))->toBe('Usia berapa?')
        ->and($f->teks('jawaban', 'en'))->toBe('6 tahun');
});

test('teks memakai bahasa aktif aplikasi', function () {
    $f = Faq::create(['pertanyaan_id' => 'Usia berapa?', 'pertanyaan_en' => 'What age?', 'jawaban_id' => 'x']);
    app()->setLocale('en');
    expect($f->teks('pertanyaan'))->toBe('What age?');
});

test('scope tampil mengurutkan dan menyaring', function () {
    Faq::create(['pertanyaan_id' => 'B', 'jawaban_id' => 'x', 'urutan' => 2, 'tampil' => true]);
    Faq::create(['pertanyaan_id' => 'A', 'jawaban_id' => 'x', 'urutan' => 1, 'tampil' => true]);
    Faq::create(['pertanyaan_id' => 'C', 'jawaban_id' => 'x', 'urutan' => 0, 'tampil' => false]);
    expect(Faq::tampil()->pluck('pertanyaan_id')->all())->toBe(['A', 'B']);
});

test('link whatsapp memakai format internasional dan pesan per bahasa', function () {
    Pengaturan::simpan(['wa_nomor' => '0812-3456-789', 'wa_pesan_id' => 'Halo MyRobo', 'wa_pesan_en' => '']);
    expect(KontenSitus::waUrl('id'))->toBe('https://wa.me/628123456789?text=Halo+MyRobo')
        ->and(KontenSitus::waUrl('en'))->toBe('https://wa.me/628123456789?text=Halo+MyRobo');

    Pengaturan::simpan(['wa_nomor' => '+62 812 3456 789', 'wa_pesan_en' => 'Hi MyRobo']);
    expect(KontenSitus::waUrl('en'))->toBe('https://wa.me/628123456789?text=Hi+MyRobo');

    Pengaturan::simpan(['wa_nomor' => '']);
    expect(KontenSitus::waUrl())->toBeNull();
});

test('pengaturan tersimpan dan terbaca ulang setelah diubah', function () {
    expect(Pengaturan::ambil('email', 'kosong'))->toBe('kosong');
    Pengaturan::simpan(['email' => 'halo@myrobo.test']);
    expect(Pengaturan::ambil('email'))->toBe('halo@myrobo.test');
    Pengaturan::simpan(['email' => 'baru@myrobo.test']);
    expect(Pengaturan::ambil('email'))->toBe('baru@myrobo.test');
});

test('slug kompetisi dibuat otomatis dan unik', function () {
    $a = Kompetisi::create(['nama_id' => 'CROC 2026']);
    $b = Kompetisi::create(['nama_id' => 'CROC 2026']);
    expect($a->slug)->toBe('croc-2026')->and($b->slug)->toBe('croc-2026-2')
        ->and($a->getRouteKeyName())->toBe('slug');
});

test('gambar lebar diperkecil ke 1920 px', function () {
    Storage::fake('public');
    $path = GambarKonten::simpan(UploadedFile::fake()->image('besar.jpg', 4000, 3000), 'kursus');
    Storage::disk('public')->assertExists($path);
    [$w, $h] = getimagesize(Storage::disk('public')->path($path));
    expect($w)->toBe(1920)->and($h)->toBe(1440)->and($path)->toEndWith('.webp');
});

test('gambar kecil tidak diperbesar dan PNG tetap PNG', function () {
    Storage::fake('public');
    $path = GambarKonten::simpan(UploadedFile::fake()->image('logo.png', 300, 120), 'mitra');
    [$w] = getimagesize(Storage::disk('public')->path($path));
    expect($w)->toBe(300)->and($path)->toEndWith('.png');
});

test('aturan validasi gambar menolak HEIC dan lebih dari 10 MB', function () {
    expect(array_slice(GambarKonten::aturan(), 0, 3))->toBe(['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'])
        ->and(GambarKonten::aturan()[3])->toBeInstanceOf(\App\Rules\BatasPiksel::class);
});

test('menghapus kompetisi ikut menghapus foto dan juara', function () {
    $k = Kompetisi::create(['nama_id' => 'CROC 2026']);
    $k->foto()->create(['path' => 'kompetisi/a.webp']);
    $k->juara()->create(['nama' => 'Ershafiq', 'peringkat' => 'Juara 3']);
    $k->delete();
    expect(KompetisiFoto::count())->toBe(0)->and(Juara::count())->toBe(0);
});

test('poster PNG disimpan sebagai WebP, termasuk PNG berpalet', function () {
    Storage::fake('public');
    $path = GambarKonten::simpan(UploadedFile::fake()->image('poster.png', 1600, 2000), 'poster', 1200, foto: true);
    expect($path)->toEndWith('.webp')->and(getimagesize(Storage::disk('public')->path($path))[0])->toBe(1200);

    $berkas = tempnam(sys_get_temp_dir(), 'png');
    $palet = imagecreate(300, 400);
    imagecolorallocate($palet, 11, 45, 114);
    imagepng($palet, $berkas);
    $path = GambarKonten::simpan(new UploadedFile($berkas, 'palet.png', 'image/png', null, true), 'poster', 1200, foto: true);
    unlink($berkas);
    expect($path)->toEndWith('.webp')->and(getimagesize(Storage::disk('public')->path($path))[0])->toBe(300);
});
