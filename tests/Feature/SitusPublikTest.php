<?php

use App\Models\Situs\Event;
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
        ->assertDontSee('id="kursus"', false)->assertDontSee('id="lokasi"', false);
    Testimoni::create(['nama' => 'Ibu Rina', 'isi_id' => 'Anak saya senang', 'tampil' => true]);
    $this->get('/')->assertSee('id="testimoni"', false)->assertSee('Anak saya senang');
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

test('footer memuat QR WhatsApp hanya bila nomor diisi', function () {
    $this->get('/')->assertSee('data-qr="https://wa.me/6281234567890?text=Halo"', false);
    Pengaturan::simpan(['wa_nomor' => '']);
    $this->get('/')->assertDontSee('data-qr', false);
});

test('keunggulan tanpa foto memakai nomor urut, dengan foto memakai gambarnya', function () {
    \App\Models\Situs\Keunggulan::create(['judul_id' => 'Belajar sambil merakit', 'tampil' => true]);
    $this->get('/')->assertSee('Belajar sambil merakit')->assertDontSee('konten/foto-uji.webp', false);
    \App\Models\Situs\Keunggulan::create(['judul_id' => 'Kelas kecil', 'gambar' => 'konten/foto-uji.webp', 'tampil' => true]);
    \App\Support\KontenSitus::lupakanCache();
    $this->get('/')->assertSee('konten/foto-uji.webp', false);
});

test('pita sekolah mitra selalu berjalan dan salinannya disembunyikan dari pembaca layar', function () {
    \App\Models\Situs\Mitra::create(['nama' => 'SDN Uji Satu', 'tampil' => true]);
    $html = $this->get('/')->assertSee('pita-isi', false)->getContent();
    expect(substr_count($html, 'SDN Uji Satu'))->toBe(28)
        ->and(substr_count($html, 'pita-salinan'))->toBe(27)
        ->and(preg_match_all('/pita-salinan"\s+aria-hidden="true"/', $html))->toBe(27);
});

test('halaman publik tidak menautkan sistem internal, tetapi halaman login tetap bisa dibuka lewat URL', function () {
    foreach (['/', '/en', '/kursus', '/kompetisi', '/program-sekolah', '/tentang-kami'] as $p) {
        $this->get($p)->assertOk()->assertDontSee('/internal', false);
    }
    $this->get('/internal/login')->assertOk();
});

test('setiap halaman publik membawa kerangka untuk semua halaman tujuan', function () {
    foreach (['/', '/en', '/kursus', '/kompetisi', '/program-sekolah', '/tentang-kami'] as $p) {
        $html = $this->get($p)->assertOk()->getContent();
        foreach (['beranda', 'kursus', 'kompetisi', 'kompetisi-detail', 'program-sekolah', 'tentang-kami'] as $h) {
            expect($html)->toContain("<template data-kerangka=\"{$h}\">");
        }
    }
});

/** Potongan HTML bagian event saja (tanpa kartu pojok). */
function bagianEvent(string $html): string
{
    preg_match('#<section id="event".*?</section>#s', $html, $m);

    return $m[0] ?? '';
}

test('event terdekat tampil lebih dulu', function () {
    Event::create(['nama_id' => 'Pameran Robot', 'tanggal_mulai' => today()->addMonth()]);
    Event::create(['nama_id' => 'Lomba Robot', 'tanggal_mulai' => today()->addDay()]);
    expect(bagianEvent($this->get('/')->assertOk()->getContent()))->toMatch('/Lomba Robot.*Event berikutnya.*Pameran Robot/s');
});

test('event tampil sampai hari terakhirnya', function () {
    Event::create(['nama_id' => 'Event Hari Ini', 'tanggal_mulai' => today()]);
    Event::create(['nama_id' => 'Event Tiga Hari', 'tanggal_mulai' => today()->subDays(2), 'tanggal_selesai' => today()]);
    Event::create(['nama_id' => 'Event Kemarin', 'tanggal_mulai' => today()->subDay()]);
    $this->get('/')->assertSee('Event Hari Ini')->assertSee('Event Tiga Hari')->assertDontSee('Event Kemarin');
});

test('event hilang setelah lewat walau cache halaman masih berlaku', function () {
    $this->travelTo(today()->setTime(23, 0));
    Event::create(['nama_id' => 'Lomba Robot', 'tanggal_mulai' => today()]);
    $this->get('/')->assertSee('Lomba Robot');
    $this->travel(2)->hours();
    expect(cache()->has('situs.beranda.id'))->toBeTrue();
    $this->get('/')->assertOk()->assertDontSee('Lomba Robot');
});

test('cache beranda dari versi lama tanpa event tidak merusak halaman', function () {
    $this->get('/')->assertOk();
    $lama = cache()->get('situs.beranda.id');
    expect($lama)->toHaveKey('event');
    cache()->put('situs.beranda.id', \Illuminate\Support\Arr::except($lama, 'event'), 600);
    $this->get('/')->assertOk()->assertDontSee('id="event"', false);
});

test('tombol daftar event membuka WhatsApp dengan nama event', function () {
    Event::create(['nama_id' => 'Lomba Robot', 'nama_en' => 'Robot Contest', 'tanggal_mulai' => today()->addDay()]);
    $this->get('/')->assertSee('https://wa.me/6281234567890?text=' . urlencode('Halo MyRobo, saya ingin mendaftar event Lomba Robot.'), false);
    $this->get('/en')->assertSee(urlencode('Hi MyRobo, I would like to register for Robot Contest.'), false);
});

test('tanpa nomor WA event tetap tampil tanpa tombol daftar', function () {
    Pengaturan::simpan(['wa_nomor' => '']);
    Event::create(['nama_id' => 'Lomba Robot', 'tanggal_mulai' => today()->addDay()]);
    $this->get('/')->assertSee('Lomba Robot')->assertDontSee('wa.me', false)->assertDontSee('Daftar lewat WhatsApp');
});

test('event tanpa poster, lokasi, dan keterangan tetap tampil', function () {
    Event::create(['nama_id' => 'Lomba Robot', 'tanggal_mulai' => today()->addDay()]);
    expect(bagianEvent($this->get('/')->getContent()))->toContain('Lomba Robot')->not->toContain('<img');
    Event::sole()->update(['poster' => 'situs/poster/uji.webp']);
    expect(bagianEvent($this->get('/')->getContent()))->toContain('situs/poster/uji.webp');
});

test('tanpa event, bagian dan kartunya tidak dirender', function () {
    Event::create(['nama_id' => 'Rahasia', 'tanggal_mulai' => today()->addDay(), 'tampil' => false]);
    $this->get('/')->assertDontSee('id="event"', false)->assertDontSee('data-kartu-event', false)->assertDontSee('Rahasia');
});

test('kartu pojok hanya untuk event terdekat dan hanya di beranda', function () {
    Event::create(['nama_id' => 'Pameran Robot', 'tanggal_mulai' => today()->addMonth()]);
    $dekat = Event::create(['nama_id' => 'Lomba Robot', 'tanggal_mulai' => today()->addDay()]);
    $html = $this->get('/')->getContent();
    expect(substr_count($html, 'data-kartu-event='))->toBe(1)
        ->and($html)->toMatch('/<aside[^>]*data-kartu-event="' . $dekat->id . '-' . today()->addDay()->format('Ymd') . '"[^>]*\shidden/')
        ->and(strpos($html, 'data-kartu-event='))->toBeLessThan(strpos($html, '<section id="event"'));
    $this->get('/kursus')->assertDontSee('data-kartu-event', false);
});

test('bagian angka sudah dihapus dari beranda dan panel', function () {
    \Illuminate\Support\Facades\DB::table('situs_angka')->insert(['label_id' => 'Siswa aktif', 'nilai' => '120', 'tampil' => true]);
    $this->get('/')->assertOk()->assertDontSee('id="angka"', false)->assertDontSee('Siswa aktif');
    expect(\App\Support\JenisKonten::semua())->not->toHaveKey('angka');
});

test('nomor bab beranda berurutan walau ada bagian yang kosong', function () {
    Kursus::create(['nama_id' => 'Basic Novice', 'tampil' => true]);
    \App\Models\Situs\Materi::create(['jenis' => 'belajar', 'judul_id' => 'Mekanika', 'tampil' => true]);
    preg_match_all('/class="kepala__no">(\d+)</', $this->get('/')->getContent(), $m);
    expect($m[1])->toBe(['01', '02']);
});

test('semua isi beranda datang dari server tanpa menunggu JavaScript', function () {
    foreach (['Satu', 'Dua', 'Tiga'] as $n) {
        \App\Models\Situs\Keunggulan::create(['judul_id' => "Keunggulan $n", 'tampil' => true]);
        Kursus::create(['nama_id' => "Level $n", 'poin_id' => "Materi $n", 'tampil' => true]);
    }
    $r = $this->get('/');
    foreach (['Satu', 'Dua', 'Tiga'] as $n) {
        $r->assertSee("Keunggulan $n")->assertSee("Level $n")->assertSee("Materi $n");
    }
});

test('tanda kata miring di judul diubah menjadi em dan isinya tetap di-escape', function () {
    $html = view('situs.partials.kepala-bagian', ['id' => 'x', 'judul' => 'Kenapa *pilih* <b>'])->render();
    expect($html)->toContain('Kenapa <em>pilih</em> &lt;b&gt;');
});

test('semua aset yang dipanggil Blade ada di hasil build', function () {
    $manifest = public_path('build/manifest.json');
    if (! is_file($manifest)) {
        $this->markTestSkipped('Belum ada hasil build.');
    }
    $isi = json_decode(file_get_contents($manifest), true);
    foreach (\Illuminate\Support\Facades\File::allFiles([resource_path('views'), app_path('Support')]) as $berkas) {
        preg_match_all("/['\"](resources\/(?:css|js|images)\/[^'\"]+)['\"]/", $berkas->getContents(), $m);
        foreach ($m[1] as $aset) {
            expect(isset($isi[$aset]))->toBeTrue("{$aset} dipakai {$berkas->getFilename()} tetapi tidak ada di manifest.");
            expect(is_file(public_path('build/' . $isi[$aset]['file'])))->toBeTrue();
        }
    }
});
