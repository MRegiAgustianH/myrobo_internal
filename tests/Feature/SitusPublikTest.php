<?php

use App\Models\Situs\Angka;
use App\Models\Situs\Faq;
use App\Models\Situs\Kompetisi;
use App\Models\Situs\Kursus;
use App\Models\Situs\Lokasi;
use App\Models\Situs\Pengaturan;
use App\Models\Situs\Testimoni;
use Illuminate\Support\Facades\File;

beforeEach(fn () => Pengaturan::simpan([
    'wa_nomor' => '081234567890', 'wa_pesan_id' => 'Halo', 'hero_judul_id' => 'Belajar Robotik', 'hero_judul_en' => 'Learn Robotics',
]));

test('semua halaman publik ID dan EN tampil', function () {
    $k = Kompetisi::create(['nama_id' => 'CROC 2026', 'tampil' => true]);
    foreach (['/', '/kursus', '/kompetisi', "/kompetisi/{$k->slug}", '/program-sekolah', '/tentang-kami'] as $p) {
        $this->get($p)->assertOk()->assertSee('lang="id"', false);
        $this->get('/en' . ($p === '/' ? '' : $p))->assertOk()->assertSee('lang="en"', false);
    }
});

test('beranda EN memakai teks EN, fallback ke ID bila kosong', function () {
    Faq::create(['pertanyaan_id' => 'Usia berapa?', 'jawaban_id' => '6 tahun', 'tampil' => true]);
    $this->get('/en')->assertSee('Learn Robotics')->assertSee('Usia berapa?')->assertDontSee('Belajar Robotik');
    $this->get('/')->assertSee('Belajar Robotik');
});

test('bagian tanpa isi tidak dirender', function () {
    $this->get('/')->assertDontSee('id="testimoni"', false)->assertDontSee('id="faq"', false)
        ->assertDontSee('id="angka"', false)->assertDontSee('id="kursus"', false)->assertDontSee('id="lokasi"', false);
    Testimoni::create(['nama' => 'Ibu Rina', 'isi_id' => 'Anak saya senang', 'tampil' => true]);
    Angka::create(['label_id' => 'Siswa aktif', 'nilai' => '120', 'tampil' => true]);
    $this->get('/')->assertSee('id="testimoni"', false)->assertSee('id="angka"', false)->assertSee('Anak saya senang');
});

test('item tersembunyi tidak tampil', function () {
    Faq::create(['pertanyaan_id' => 'Rahasia?', 'jawaban_id' => 'x', 'tampil' => false]);
    $this->get('/')->assertDontSee('Rahasia?');
});

test('semua tombol CTA mengarah ke WhatsApp', function () {
    $this->get('/')->assertSee('https://wa.me/6281234567890?text=Halo', false);
});

test('tanpa nomor WA, tombol CTA tidak dirender', function () {
    Pengaturan::simpan(['wa_nomor' => '']);
    $this->get('/')->assertOk()->assertDontSee('wa.me', false);
});

test('hreflang, canonical, dan og tersedia', function () {
    $this->get('/kursus')
        ->assertSee('hreflang="en" href="' . url('/en/kursus') . '"', false)
        ->assertSee('hreflang="id" href="' . url('/kursus') . '"', false)
        ->assertSee('rel="canonical" href="' . url('/kursus') . '"', false)
        ->assertSee('property="og:title"', false);
});

test('pengalih bahasa menunjuk halaman yang sama', function () {
    $this->get('/tentang-kami')->assertSee('href="' . url('/en/tentang-kami') . '"', false);
    $k = Kompetisi::create(['nama_id' => 'CROC 2026', 'tampil' => true]);
    $this->get("/en/kompetisi/{$k->slug}")->assertSee('href="' . url("/kompetisi/{$k->slug}") . '"', false);
});

test('menu hanya menunjuk halaman yang ada', function () {
    $html = $this->get('/')->getContent();
    preg_match_all('#<nav[^>]*aria-label="Menu utama"[^>]*>(.*?)</nav>#s', $html, $m);
    preg_match_all('#href="([^"]+)"#', $m[1][0] ?? '', $links);
    expect($links[1])->not->toBeEmpty();
    foreach ($links[1] as $href) {
        if (str_starts_with($href, url('/'))) {
            $this->get(substr($href, strlen(url('/'))) ?: '/')->assertOk();
        }
    }
});

test('kompetisi tersembunyi dan slug salah 404', function () {
    $k = Kompetisi::create(['nama_id' => 'Rahasia', 'tampil' => false]);
    $this->get("/kompetisi/{$k->slug}")->assertNotFound();
    $this->get('/kompetisi/tidak-ada')->assertNotFound();
});

test('detail kompetisi menampilkan juara', function () {
    $k = Kompetisi::create(['nama_id' => 'CROC 2026', 'tampil' => true]);
    $k->juara()->create(['nama' => 'Ershafiq Avisha Alvariandra', 'peringkat' => 'Juara 3', 'kategori_id' => 'Fast Build Expert']);
    $this->get("/kompetisi/{$k->slug}")->assertSee('Ershafiq Avisha Alvariandra')->assertSee('Fast Build Expert');
});

test('halaman kursus menampilkan poin materi per level', function () {
    Kursus::create(['nama_id' => 'Basic Novice', 'deskripsi_id' => 'Level awal', 'poin_id' => "Merakit\nMotor", 'tampil' => true]);
    $this->get('/kursus')->assertSee('Basic Novice')->assertSee('Merakit')->assertSee('id="basic-novice"', false);
});

test('lokasi tanpa koordinat tetap tampil di daftar', function () {
    Lokasi::create(['nama' => 'MyRobo Cianjur', 'alamat' => 'Jl. Contoh', 'tampil' => true]);
    $this->get('/tentang-kami')->assertSee('MyRobo Cianjur');
});

test('perubahan konten langsung tampil walau halaman sudah di-cache', function () {
    $this->get('/')->assertDontSee('Pertanyaan baru?');
    $this->actingAs(\App\Models\User::factory()->create(['role' => 'superadmin']))
        ->post(route('konten.daftar.store', 'faq'), ['pertanyaan_id' => 'Pertanyaan baru?', 'jawaban_id' => 'x', 'tampil' => 1]);
    auth()->logout();
    $this->get('/')->assertSee('Pertanyaan baru?');
});

test('sitemap berisi halaman ID dan EN', function () {
    $k = Kompetisi::create(['nama_id' => 'CROC 2026', 'tampil' => true]);
    $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')
        ->assertSee(url('/en/kursus'), false)->assertSee(url("/kompetisi/{$k->slug}"), false);
});

test('beranda punya data terstruktur organisasi', function () {
    $this->get('/')->assertSee('"@type":"EducationalOrganization"', false);
});

test('halaman publik tidak memuat bundel internal', function () {
    $this->get('/')->assertDontSee('resources/js/app.js', false)->assertDontSee('app.js', false);
});

test('tidak ada em dash di teks antarmuka situs', function () {
    $isi = collect(File::allFiles(resource_path('views/situs')))->map(fn ($f) => $f->getContents())->implode('')
        . File::get(lang_path('id/situs.php')) . File::get(lang_path('en/situs.php'));
    expect($isi)->not->toContain('—')->not->toContain('–');
});

test('beranda dengan semua bagian terisi tampil tanpa error di kedua bahasa', function () {
    $this->seed(\Database\Seeders\KontenSitusContohSeeder::class);
    foreach (['/', '/en', '/kursus', '/program-sekolah', '/tentang-kami', '/kompetisi', '/kompetisi/contoh-kompetisi-2026'] as $p) {
        $this->get($p)->assertOk();
    }
    $this->get('/')->assertSee('id="kursus"', false)->assertSee('id="metode"', false)->assertSee('id="prestasi"', false)
        ->assertSee('id="mitra"', false)->assertSee('id="lokasi"', false)->assertSee('data-pulau="peta"', false);
});
