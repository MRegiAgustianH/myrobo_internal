<?php

use App\Models\Cabang;
use App\Models\Situs\Event;
use App\Models\Situs\Faq;
use App\Models\Situs\Kompetisi;
use App\Models\Situs\Kursus;
use App\Models\Situs\Mitra;
use App\Models\Situs\Pengaturan;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('public');
    $this->m = User::factory()->create(['role' => 'marketing']);
});

test('marketing menambah FAQ dua bahasa', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'faq'), [
        'pertanyaan_id' => 'Mulai usia berapa?', 'pertanyaan_en' => 'From what age?',
        'jawaban_id' => 'Mulai 6 tahun.', 'jawaban_en' => '', 'tampil' => 1,
    ])->assertSessionHasNoErrors()->assertRedirect(route('konten.daftar.index', 'faq'));

    $faq = Faq::sole();
    expect($faq->teks('jawaban', 'en'))->toBe('Mulai 6 tahun.')
        ->and($faq->teks('pertanyaan', 'en'))->toBe('From what age?')
        ->and($faq->tampil)->toBeTrue();
});

test('isian ID wajib, EN opsional', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'faq'), ['pertanyaan_en' => 'x'])
        ->assertSessionHasErrors(['pertanyaan_id', 'jawaban_id']);
    expect(Faq::count())->toBe(0);
});

test('ubah dan sembunyikan item', function () {
    $faq = Faq::create(['pertanyaan_id' => 'Lama', 'jawaban_id' => 'x']);
    $this->actingAs($this->m)->put(route('konten.daftar.update', ['faq', $faq->id]), [
        'pertanyaan_id' => 'Baru', 'jawaban_id' => 'y',
    ])->assertSessionHasNoErrors();
    $faq->refresh();
    expect($faq->pertanyaan_id)->toBe('Baru')->and($faq->tampil)->toBeFalse();
});

test('hapus item ikut menghapus gambarnya', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'mitra'), [
        'nama' => 'SDN 1 Cianjur', 'logo' => UploadedFile::fake()->image('logo.png', 400, 200), 'tampil' => 1,
    ])->assertSessionHasNoErrors();
    $mitra = Mitra::sole();
    Storage::disk('public')->assertExists($mitra->logo);

    $this->actingAs($this->m)->delete(route('konten.daftar.destroy', ['mitra', $mitra->id]))->assertRedirect();
    expect(Mitra::count())->toBe(0);
    Storage::disk('public')->assertMissing($mitra->logo);
});

test('ganti gambar menghapus gambar lama, tanpa unggahan gambar lama tetap', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'mitra'), [
        'nama' => 'SDN 1', 'logo' => UploadedFile::fake()->image('a.png'), 'tampil' => 1,
    ]);
    $lama = Mitra::sole()->logo;

    $this->actingAs($this->m)->put(route('konten.daftar.update', ['mitra', Mitra::sole()->id]), ['nama' => 'SDN 1 Baru', 'tampil' => 1]);
    expect(Mitra::sole()->logo)->toBe($lama);

    $this->actingAs($this->m)->put(route('konten.daftar.update', ['mitra', Mitra::sole()->id]), [
        'nama' => 'SDN 1 Baru', 'logo' => UploadedFile::fake()->image('b.png'), 'tampil' => 1,
    ]);
    expect(Mitra::sole()->logo)->not->toBe($lama);
    Storage::disk('public')->assertMissing($lama);
});

test('unggahan terlalu besar atau HEIC ditolak dengan pesan', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'mitra'), [
        'nama' => 'SDN 1', 'logo' => UploadedFile::fake()->create('logo.heic', 200, 'image/heic'),
    ])->assertSessionHasErrors('logo');
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'mitra'), [
        'nama' => 'SDN 1', 'logo' => UploadedFile::fake()->image('logo.jpg')->size(11000),
    ])->assertSessionHasErrors('logo');
    expect(Mitra::count())->toBe(0);
});

test('jenis yang tidak terdaftar 404', function () {
    $this->actingAs($this->m)->get('/internal/konten-website/daftar/users')->assertNotFound();
});

test('urutan bisa diubah', function () {
    $a = Faq::create(['pertanyaan_id' => 'A', 'jawaban_id' => 'x', 'urutan' => 0]);
    $b = Faq::create(['pertanyaan_id' => 'B', 'jawaban_id' => 'x', 'urutan' => 1]);
    $c = Faq::create(['pertanyaan_id' => 'C', 'jawaban_id' => 'x', 'urutan' => 2]);

    $this->actingAs($this->m)->post(route('konten.daftar.urutan', 'faq'), ['ids' => [$c->id, $a->id, $b->id]])
        ->assertRedirect();
    expect(Faq::tampil()->pluck('pertanyaan_id')->all())->toBe(['C', 'A', 'B']);
});

test('kursus menyimpan poin materi per baris dan slug otomatis', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'kursus'), [
        'nama_id' => 'Basic Novice', 'deskripsi_id' => 'Level awal', 'poin_id' => "Merakit\nMenggerakkan motor\n", 'usia' => '5-7 tahun', 'tampil' => 1,
    ])->assertSessionHasNoErrors();
    $k = Kursus::sole();
    expect($k->slug)->toBe('basic-novice')->and($k->daftarPoin('id'))->toBe(['Merakit', 'Menggerakkan motor']);
});

test('belajar dan metode memakai tabel yang sama dengan jenis berbeda', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'metode'), ['judul_id' => 'Rakit', 'deskripsi_id' => 'x', 'tampil' => 1]);
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'belajar'), ['judul_id' => 'Mekanika', 'deskripsi_id' => 'x', 'tampil' => 1]);
    expect(\App\Models\Situs\Materi::where('jenis', 'metode')->pluck('judul_id')->all())->toBe(['Rakit']);
    $this->actingAs($this->m)->get(route('konten.daftar.index', 'metode'))->assertSee('Rakit')->assertDontSee('Mekanika');
});

test('koordinat lokasi divalidasi', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'lokasi'), ['nama' => 'Cianjur', 'lat' => '200', 'lng' => '107'])
        ->assertSessionHasErrors('lat');
});

test('kompetisi dengan foto dan juara', function () {
    $this->actingAs($this->m)->post(route('konten.kompetisi.store'), [
        'nama_id' => 'CROC 2026', 'tanggal' => '2026-11-20', 'deskripsi_id' => 'Lomba coding robotik', 'tampil' => 1, 'di_beranda' => 1,
        'sampul' => UploadedFile::fake()->image('sampul.jpg', 2400, 1600),
    ])->assertSessionHasNoErrors();
    $k = Kompetisi::sole();
    expect($k->slug)->toBe('croc-2026')->and($k->di_beranda)->toBeTrue();

    $this->actingAs($this->m)->post(route('konten.kompetisi.foto.store', $k), [
        'foto' => [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg')],
    ])->assertSessionHasNoErrors();
    $this->actingAs($this->m)->post(route('konten.kompetisi.juara.store', $k), [
        'nama' => 'Ershafiq Avisha Alvariandra', 'peringkat' => 'Juara 3', 'kategori_id' => 'Fast Build Expert',
    ])->assertSessionHasNoErrors();

    expect($k->foto()->count())->toBe(2)->and($k->juara()->sole()->peringkat)->toBe('Juara 3');

    $foto = $k->foto()->first();
    $this->actingAs($this->m)->delete(route('konten.kompetisi.foto.destroy', [$k, $foto->id]))->assertRedirect();
    Storage::disk('public')->assertMissing($foto->path);
    expect($k->foto()->count())->toBe(1);
});

test('halaman ubah kompetisi terbuka lewat slug', function () {
    $k = Kompetisi::create(['nama_id' => 'CROC 2026']);
    $this->actingAs($this->m)->get(route('konten.kompetisi.edit', $k))->assertOk()->assertSee('CROC 2026');
});

test('pengaturan WA tersimpan dan cache situs dibersihkan', function () {
    Cache::put('situs.beranda.id', 'lama');
    expect(Pengaturan::ambil('wa_nomor'))->toBeNull();

    $this->actingAs($this->m)->put(route('konten.pengaturan.update'), [
        'wa_nomor' => '0812-3456-7890', 'wa_pesan_id' => 'Halo', 'instagram' => 'https://www.instagram.com/myrobo_official',
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect(Pengaturan::ambil('wa_nomor'))->toBe('0812-3456-7890')
        ->and(Cache::has('situs.beranda.id'))->toBeFalse();
});

test('nomor WA dan URL media sosial divalidasi', function () {
    $this->actingAs($this->m)->put(route('konten.pengaturan.update'), ['wa_nomor' => 'halo', 'instagram' => 'bukan url'])
        ->assertSessionHasErrors(['wa_nomor', 'instagram']);
});

test('role lain tidak bisa membuka atau mengubah panel konten', function () {
    $cabang = Cabang::create(['nama_cabang' => 'CIANJUR', 'kode_cabang' => 'CJR001']);
    foreach (['admin_cabang', 'instruktur', 'bendahara'] as $role) {
        $u = User::factory()->create(['role' => $role, 'cabang_id' => $cabang->id]);
        $this->actingAs($u)->get(route('konten.daftar.index', 'faq'))->assertForbidden();
        $this->actingAs($u)->post(route('konten.daftar.store', 'faq'), ['pertanyaan_id' => 'x', 'jawaban_id' => 'y'])->assertForbidden();
    }
    expect(Faq::count())->toBe(0);
});

test('daftar kosong menampilkan pesan kosong', function () {
    $this->actingAs($this->m)->get(route('konten.daftar.index', 'testimoni'))
        ->assertOk()->assertSee('Belum ada testimoni');
});

test('ringkasan panel menampilkan jumlah per jenis', function () {
    Faq::create(['pertanyaan_id' => 'A', 'jawaban_id' => 'x']);
    $this->actingAs($this->m)->get(route('konten.index'))
        ->assertOk()->assertSee('FAQ')->assertSee(route('konten.daftar.index', 'faq'), false)->assertSee(route('konten.kompetisi.index'), false);
});

test('simpan konten tercatat di log aktivitas', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'faq'), ['pertanyaan_id' => 'A', 'jawaban_id' => 'x', 'tampil' => 1]);
    expect(\App\Models\ActivityLog::where('user_id', $this->m->id)->exists())->toBeTrue();
});

test('marketing menambah event', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'event'), [
        'nama_id' => 'Lomba Robot', 'tanggal_mulai' => '2027-01-12', 'tampil' => 1,
        'poster' => UploadedFile::fake()->image('poster.png', 1080, 1350),
    ])->assertSessionHasNoErrors()->assertRedirect(route('konten.daftar.index', 'event'));

    $e = Event::sole();
    expect($e->tanggal_mulai->toDateString())->toBe('2027-01-12')->and($e->tanggal_selesai)->toBeNull();
    Storage::disk('public')->assertExists($e->poster);
    expect($e->poster)->toEndWith('.webp');
});

test('event wajib nama dan tanggal mulai', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'event'), [])
        ->assertSessionHasErrors(['nama_id', 'tanggal_mulai']);
    expect(Event::count())->toBe(0);
});

test('tanggal selesai event tidak boleh sebelum tanggal mulai', function () {
    $kirim = fn ($selesai) => $this->actingAs($this->m)->post(route('konten.daftar.store', 'event'), [
        'nama_id' => 'Lomba', 'tanggal_mulai' => '2027-01-12', 'tanggal_selesai' => $selesai,
    ]);
    $kirim('2027-01-10')->assertSessionHasErrors('tanggal_selesai');
    expect(Event::count())->toBe(0);
    $kirim('2027-01-12')->assertSessionHasNoErrors();
});

test('form ubah event membawa tanggal yang tersimpan', function () {
    Event::create(['nama_id' => 'Lomba', 'tanggal_mulai' => '2027-01-12']);
    $html = $this->actingAs($this->m)->get(route('konten.daftar.index', 'event'))->assertOk()->getContent();
    expect($html)->toContain('2027-01-12')->not->toContain('2027-01-12T')->not->toContain('2027-01-11')
        ->toContain('type="date"');
});

test('daftar event tanpa tombol urutan dan menandai event yang sudah lewat', function () {
    Event::create(['nama_id' => 'Nanti', 'tanggal_mulai' => today()->addDay()]);
    $url = route('konten.daftar.index', 'event');
    $this->actingAs($this->m)->get($url)->assertDontSee('Sudah lewat');
    Event::create(['nama_id' => 'Kemarin', 'tanggal_mulai' => today()->subDay()]);
    $this->actingAs($this->m)->get($url)->assertSee('Sudah lewat')
        ->assertDontSee('Pindah naik')->assertDontSee('Pindah turun');
});

test('tanggal event ditulis lengkap di kedua bahasa', function () {
    $satu = new Event(['tanggal_mulai' => '2027-01-12']);
    $sama = new Event(['tanggal_mulai' => '2027-01-12', 'tanggal_selesai' => '2027-01-12']);
    $tiga = new Event(['tanggal_mulai' => '2027-01-12', 'tanggal_selesai' => '2027-01-14']);
    $rentang = fn ($a, $b) => (new Event(['tanggal_mulai' => $a, 'tanggal_selesai' => $b]))->tanggalTeks();
    expect($satu->tanggalTeks())->toBe('12 Januari 2027')
        ->and($sama->tanggalTeks())->toBe('12 Januari 2027')
        ->and($tiga->tanggalTeks())->toBe('12 sampai 14 Januari 2027')
        ->and($rentang('2027-01-30', '2027-02-02'))->toBe('30 Januari sampai 2 Februari 2027')
        ->and($rentang('2026-12-31', '2027-01-01'))->toBe('31 Desember 2026 sampai 1 Januari 2027');
    app()->setLocale('en');
    expect($tiga->tanggalTeks())->toBe('12 to 14 January 2027');
});

test('tanggal event di panel selalu berbahasa Indonesia', function () {
    app()->setLocale('en');
    Event::create(['nama_id' => 'Lomba', 'tanggal_mulai' => '2027-01-12', 'tanggal_selesai' => '2027-01-14']);
    $this->actingAs($this->m)->get(route('konten.daftar.index', 'event'))->assertSee('12 sampai 14 Januari 2027');
});

test('potongan tampilan berawalan garis bawah tidak diabaikan git', function () {
    $hasil = \Illuminate\Support\Facades\Process::path(base_path())->run('git check-ignore resources/views/konten/_isian.blade.php');
    expect(trim($hasil->output()))->toBe('');
});

test('teks beranda baru bisa diubah dari pengaturan dan tampil di website', function () {
    $isi = [
        'wa_nomor' => '0812-3456-7890',
        'hero_cta_id' => 'Daftar Coba Gratis', 'hero_slogan_id' => 'merakit sambil bermain',
        'hero_info_1_id' => 'Usia 6 sampai 15', 'hero_info_4_id' => 'Lomba nasional',
        'tentang_id' => 'Kalimat tentang kami yang baru.',
        'penutup_judul_id' => 'Ayo coba, *gratis* <b>', 'penutup_teks_id' => 'Hubungi admin sekarang.',
        'penutup_teks_en' => 'Contact our admin now.',
    ];
    $this->actingAs($this->m)->put(route('konten.pengaturan.update'), $isi)->assertSessionHasNoErrors();
    $this->get(route('konten.pengaturan.edit'))->assertOk()->assertSee('merakit sambil bermain');

    $html = $this->get('/')->assertOk()
        ->assertSee('merakit sambil bermain')->assertSee('Usia 6 sampai 15')->assertSee('Lomba nasional')
        ->assertSee('Home private') // yang tidak diisi tetap memakai teks bawaan
        ->assertSee('Kalimat tentang kami yang baru.')
        ->assertSee('Ayo coba, <em>gratis</em> &lt;b&gt;', false)->assertSee('Hubungi admin sekarang.')
        ->assertDontSee('Coba Kelas Gratis')->content();
    expect(substr_count($html, 'Daftar Coba Gratis'))->toBeGreaterThanOrEqual(4); // hero, menu, melayang, penutup

    foreach (['/kursus', '/tentang-kami', '/kompetisi'] as $url) {
        $this->get($url)->assertOk()->assertSee('Daftar Coba Gratis')->assertDontSee('Coba Kelas Gratis');
    }
    $this->get('/tentang-kami')->assertSee('Kalimat tentang kami yang baru.');
    $this->get('/en')->assertOk()->assertSee('Contact our admin now.')->assertSee('merakit sambil bermain');
});

test('pengaturan kosong memakai teks bawaan dan panel menampilkannya sebagai contoh', function () {
    $this->actingAs($this->m)->get(route('konten.pengaturan.edit'))
        ->assertSee('placeholder="' . e(__('situs.hero.judul')) . '"', false)
        ->assertSee('placeholder="' . e(__('situs.hero.slogan')) . '"', false);
    $this->get('/')->assertSee(__('situs.hero.slogan'))->assertSee('Ekstrakurikuler');
    $this->get('/en')->assertSee(__('situs.hero.slogan', [], 'en'))->assertSee('Extracurricular');
});

test('pesan kesalahan pengaturan berbahasa Indonesia dan menyebut nama isian', function () {
    $this->actingAs($this->m)->put(route('konten.pengaturan.update'), [
        'hero_slogan_id' => str_repeat('a', 61), 'instagram' => 'myrobo', 'email' => 'bukan email',
    ])->assertSessionHasErrors([
        'hero_slogan_id' => 'Slogan (Indonesia) maksimal 60 huruf.',
        'instagram' => 'Link Instagram harus berupa link lengkap, diawali https://.',
        'email' => 'Format email tidak valid.',
    ]);
});
