# Company Profile & Landing Page MyRobo Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun website publik dua bahasa di `officialmyrobo.com/` (beranda interaktif 3D + halaman detail), panel "Konten Website" untuk role baru `marketing`, dan memindahkan sistem internal ke `/internal`.

**Architecture:**
- Satu aplikasi Laravel. Halaman publik dirender Blade supaya terbaca Google.
- Bagian interaktif adalah "pulau" React (three.js, GSAP, Leaflet) dari entry Vite terpisah, dipasang di atas HTML yang sudah lengkap.
- Konten disimpan di tabel `situs_*` dengan kolom `_id`/`_en`. Dikelola lewat panel di `/internal/konten-website`, dengan permission modul `konten-website`.

**Tech Stack:**
- Laravel 12, PHP 8.3 (produksi), MySQL/MariaDB, Pest;
- Blade + Tailwind 3 (internal tetap);
- React 19, @react-three/fiber 9, @react-three/drei, three, gsap, leaflet, @vitejs/plugin-react;
- GD untuk mengecilkan gambar.

**Spec:** `docs/superpowers/specs/2026-12-22-company-profile-design.md` (aset referensi di `docs/superpowers/specs/assets/2026-12-22-company-profile/`)

## Global Constraints

- **Server:** PHP 8.3 (`composer.json` `config.platform.php = "8.3.0"`). Tidak ada Node.js di server. Build Vite di laptop, diunggah sebagai `build.zip` ke `public_html`.
- **Migrasi** harus aman pada data produksi yang ada. Tidak boleh menyentuh data lama selain menambah nilai enum `marketing`.
- **Larangan:** jangan jalankan `migrate:fresh`, `refresh`, `rollback`, atau `db:seed` di produksi. Seeder konten contoh hanya untuk lokal.
- **Tes:** seluruh suite (saat ini 189) tetap lulus setiap akhir task: `php artisan test`.
- **Halaman internal** tidak memuat bundel situs, dan situs publik tidak memuat `app.js`/`app.css` internal.
- **Bahasa:** Indonesia default di `/`, Inggris di `/en/...` dengan slug yang sama. Konten EN kosong ditampilkan dengan teks ID.
- **Teks antarmuka:**
  - tanpa em dash (—);
  - tanpa kata "Get Started", "Learn More", "Explore", "Discover", "Seamless", "Revolutionary", "Cutting Edge";
  - CTA utama: "Coba Kelas Gratis" / "Try a Free Class".
- **Konten tidak boleh dikarang:**
  - bagian angka, testimoni, dan FAQ tidak tampil jika tabelnya kosong;
  - seed lokal menandai isinya dengan awalan `[CONTOH]`.
- **Dial desain:** ENERGY 3 / RHYTHM 2 / MOTION 3. Di HP (lebar < 768px), perangkat lemah, atau `prefers-reduced-motion`: tanpa WebGL, gerakan minimal.
- **Antislop (mode "selama dikerjakan"):** sebelum menulis UI, baca skill `antislop`, `antislop-ui`, `antislop-copywriting`, `antislop-human`, dan `antislop-layoutmobile`. Delivery Gate dijalankan di Task 10.
- **Maskot 3D** perlu persetujuan pengguna atas pratinjau sebelum dianggap final.

## Review Focus

1. **Konten EN belum diisi:** halaman `/en/...` menampilkan teks ID, tanpa bagian kosong atau `null`. (Task 3 dan Task 6.)
2. **Foto besar dari HP (8–15 MB, 4000px):** unggahan > 10 MB ditolak dengan pesan jelas. Yang lolos diperkecil ke lebar maks 1920px dan disimpan JPEG/WebP. HEIC ditolak dengan pesan. (Task 3.)
3. **Bookmark lama dengan query** (`/absensi?tanggal=2026-12-01`, `/dashboard?bulan=11`): dialihkan 301 ke `/internal/...` dengan query utuh. POST ke alamat lama mendapat 404/405, bukan dialihkan. (Task 1.)
4. **Akun marketing membuka `/internal/keuangan` atau `/internal/pengguna`:** mendapat 403. Role lain (instruktur, admin_cabang) membuka `/internal/konten-website`: 403. (Task 2.)
5. **WebGL tidak tersedia, gagal memuat, atau bundel 3D error:** hero tetap menampilkan HTML (judul, CTA, gambar maskot) tanpa error yang memutus halaman. (Task 8.)

---

### Task 1: Pindahkan sistem internal ke `/internal`

**Files:**
- Modify: `bootstrap/app.php`, `routes/web.php`, `routes/auth.php`
- Create: `routes/situs.php` (sementara hanya `/` dan `/en` yang mengembalikan view placeholder `situs.sementara`), `resources/views/situs/sementara.blade.php`
- Modify: view yang memakai alamat langsung, minimal `resources/views/jadwal/index.blade.php`, `resources/views/absensi/rekap-filter.blade.php`. Cari semuanya dengan pola di Step 1.
- Modify: tes yang memakai alamat langsung (`tests/Feature/**`, `get('/dashboard')`, `get('/login')`, dan seterusnya)
- Modify: `public/robots.txt`
- Test: `tests/Feature/PindahInternalTest.php`

**Interfaces:**
- Produces:
  - semua rute internal ber-URL `/internal/...` dengan **nama rute tidak berubah**;
  - `routes/situs.php` dimuat tanpa awalan;
  - konstanta JS global `window.INTERNAL_BASE = "{{ url('/internal') }}"` di `layouts/app.blade.php` untuk alamat yang dibangun di JavaScript.

- [ ] **Step 1: Tulis tes yang gagal**

```php
test('rute internal berada di bawah /internal', function () {
    expect(route('login', absolute: false))->toBe('/internal/login')
        ->and(route('dashboard', absolute: false))->toBe('/internal/dashboard');
});

test('beranda publik tampil tanpa login', function () {
    $this->get('/')->assertOk();
    $this->get('/en')->assertOk();
});

test('alamat lama GET dialihkan permanen dengan query utuh', function () {
    $this->get('/dashboard?bulan=11&tahun=2026')
        ->assertStatus(301)->assertRedirect('/internal/dashboard?bulan=11&tahun=2026');
    $this->get('/login')->assertStatus(301)->assertRedirect('/internal/login');
});

test('POST ke alamat lama tidak dialihkan', function () {
    $this->post('/login', [])->assertStatus(404);
});

test('alamat yang tidak ada tetap 404', function () {
    $this->get('/tidak-ada-halaman-ini')->assertNotFound();
});

test('tidak ada alamat internal yang ditulis langsung di view dan js', function () {
    $pola = '#[`\'"]/(jadwal|absensi|absensi-instruktur|sekolah|peserta|pembayaran|keuangan|rapor|users?|cabang|aset|dashboard)[/`\'"?$]#';
    $temuan = collect(File::allFiles([resource_path('views'), resource_path('js')]))
        ->filter(fn ($f) => preg_match($pola, $f->getContents()))
        ->map->getRelativePathname()->values()->all();
    expect($temuan)->toBe([]);
});

test('setelah login diarahkan ke /internal/dashboard', function () {
    $user = User::factory()->create(['password' => bcrypt('rahasia123')]);
    $this->post(route('login'), ['email' => $user->email, 'password' => 'rahasia123'])
        ->assertRedirect('/internal/dashboard');
});
```

- [ ] **Step 2: Jalankan dan pastikan gagal**

Run: `php artisan test --filter=PindahInternalTest`
Expected: FAIL (`/login` bukan `/internal/login`, `/` redirect 302 ke login).

- [ ] **Step 3: Implementasi**
  - `bootstrap/app.php`: ganti `web:` dengan `then:`/`using:`. Muat `routes/web.php` dengan `Route::middleware('web')->prefix('internal')->group(...)`, lalu `routes/situs.php` dengan middleware `web` tanpa awalan.
  - Hapus rute `/` lama di `web.php` dan ganti dengan `Route::redirect('/', '/internal/dashboard')` di dalam grup (`/internal` → dashboard).
  - **Pengalihan lama:** `Route::fallback` (GET/HEAD saja) di `routes/situs.php`. Cocokkan `Request::create('/internal/'.$path, 'GET')` terhadap `Route::getRoutes()->match()`. Jika cocok, `redirect('/internal/'.$path.query, 301)`. Jika tidak, `abort(404)`. Metode lain: 404.
  - **Alamat di JS** diganti `${window.INTERNAL_BASE}/jadwal/${id}` atau `route()` di Blade. `/storage/...` tidak diubah.
  - **Tes lama:** perbarui yang memakai alamat langsung ke `route(...)`.
  - `public/robots.txt`: `Disallow: /internal`.

- [ ] **Step 4: Jalankan tes**

Run: `php artisan test`
Expected: semua PASS (189 lama + 7 baru).

- [ ] **Step 5: Cek manual:** `php artisan serve`, login, lalu buka jadwal, absensi, dan cabang. Tombol edit, batalkan, hapus, dan link absensi berfungsi. Cek juga tidak ada 404 di tab Network.

- [ ] **Step 6: Commit (jika pengguna minta)**

```bash
git add -A && git commit -m "feat: pindahkan sistem internal ke /internal"
```

---

### Task 2: Role `marketing` dan modul `konten-website`

**Files:**
- Create: `database/migrations/2026_12_22_000000_add_marketing_role.php`
- Modify:
  - `app/Models/Permission.php`: `modules()` tambah `'konten-website' => 'Konten Website'`, `roles()` tambah `'marketing' => 'Marketing'`, `bawaan()`;
  - `app/Models/ModuleSetting.php` (jika daftar modul terpisah);
  - `app/Http/Controllers/UserController.php` `ROLE_VALID`;
  - `app/Http/Controllers/DashboardController.php` (`'marketing' => $this->dashboardMarketing($user)`);
  - `resources/views/layouts/navigation.blade.php` (menu "Konten Website", `data-module="konten-website"`, di kedua blok desktop dan mobile);
  - form pengguna (pilihan role).
- Create: `resources/views/dashboard-marketing.blade.php`
- Test: `tests/Feature/RoleMarketingTest.php`

**Interfaces:**
- Produces:
  - role string `marketing`;
  - modul `konten-website`. Bawaan `[c,r,u,d]`:
    - superadmin `[1,1,1,1]`;
    - admin `[1,1,1,1]`;
    - marketing `[1,1,1,1]`;
    - semua role lain `[0,0,0,0]`;
  - marketing `[0,0,0,0]` untuk semua modul lain;
  - grup rute yang dipakai Task 4: `Route::middleware(['auth','role:superadmin,admin,marketing'])->prefix('konten-website')->name('konten.')`.

- [ ] **Step 1: Tulis tes yang gagal**

```php
beforeEach(fn () => $this->seed(PermissionSeeder::class));

test('marketing hanya punya akses konten-website', function () {
    expect(Permission::bawaan('marketing', 'konten-website'))->toBe([true, true, true, true])
        ->and(Permission::bawaan('marketing', 'keuangan'))->toBe([false, false, false, false])
        ->and(Permission::bawaan('admin_cabang', 'konten-website'))->toBe([false, false, false, false])
        ->and(Permission::bawaan('superadmin', 'konten-website'))->toBe([true, true, true, true]);
});

test('akun marketing bisa dibuat dan membuka dashboard', function () {
    $m = User::factory()->create(['role' => 'marketing']);
    $this->actingAs($m)->get(route('dashboard'))->assertOk()->assertSee('Konten Website');
});

test('marketing ditolak di menu internal lain', function () {
    $m = User::factory()->create(['role' => 'marketing']);
    foreach (['keuangan.index', 'sekolah.index', 'users.index', 'jadwal.index'] as $r) {
        $this->actingAs($m)->get(route($r))->assertForbidden();
    }
});

test('sidebar marketing tidak menampilkan menu lain', function () {
    $m = User::factory()->create(['role' => 'marketing']);
    $this->actingAs($m)->get(route('dashboard'))
        ->assertSee('Konten Website')->assertDontSee('Keuangan')->assertDontSee('Data Aset');
});
```

Nama rute `users.index` dan lainnya disesuaikan dengan nama yang ada di `routes/web.php`.

- [ ] **Step 2: Jalankan dan pastikan gagal** (`php artisan test --filter=RoleMarketingTest`). Expected: FAIL, kolom enum menolak `marketing`.

- [ ] **Step 3: Implementasi**
  - Migrasi mengikuti pola `2026_12_16_000000_add_manajer_inventaris_role_and_asets_table.php`: `ALTER TABLE users MODIFY COLUMN role ENUM(<role lama>,'manajer_inventaris','marketing')`.
  - `down()` mengembalikan akun marketing ke `instruktur` lalu menghapus nilai enum.
  - Dashboard marketing: jumlah item per jenis konten (dari Task 3, tampilkan 0 sampai tabel ada) dan tombol "Buka website" ke `url('/')`.
  - `myrobo:siapkan-produksi` otomatis membuat izin baru karena mengiterasi `Permission::roles()`/`modules()`. Tambahkan tes kecil bahwa menjalankannya dua kali tidak menggandakan baris.

- [ ] **Step 4: Jalankan tes** (`php artisan test`). Expected: semua PASS.

- [ ] **Step 5: Commit (jika pengguna minta)**

---

### Task 3: Skema konten, model dua bahasa, dan pengolah gambar

**Files:**
- Create: `database/migrations/2026_12_22_000001_create_situs_tables.php`
- Create: `app/Models/Situs/{Pengaturan,Angka,Keunggulan,Kursus,Materi,Kompetisi,KompetisiFoto,Juara,Mitra,Lokasi,Testimoni,Faq}.php`
- Create: `app/Models/Concerns/Dwibahasa.php`, `app/Support/GambarKonten.php`, `app/Support/KontenSitus.php`
- Create: `database/seeders/KontenSitusContohSeeder.php` (lokal saja)
- Test: `tests/Feature/KontenSitusModelTest.php`

**Interfaces:**
- Produces:
  - **Tabel dan kolom.** Setiap kolom bertanda `*` punya pasangan `_id` dan `_en`. Semua daftar punya `urutan` (int) dan `tampil` (bool).
    - `situs_pengaturan`: `kunci` (unique), `nilai` (text)
    - `situs_angka`: `label*`, `nilai` (string), `akhiran`
    - `situs_keunggulan`: `judul*`, `deskripsi*`, `gambar`
    - `situs_kursus`: `nama*`, `usia`, `deskripsi*`, `poin*` (text, satu poin per baris), `gambar`, `slug`
    - `situs_materi`: `jenis` (enum `belajar`, `metode`), `judul*`, `deskripsi*`, `gambar`
    - `situs_kompetisi`: `slug` (unique), `nama*`, `tanggal`, `lokasi`, `deskripsi*`, `sampul`, `di_beranda` (bool)
    - `situs_kompetisi_foto`: `kompetisi_id` FK cascade, `path`, `keterangan*`
    - `situs_juara`: `kompetisi_id` FK cascade, `nama`, `peringkat`, `kategori*`, `foto`
    - `situs_mitra`: `nama`, `logo`, `kota`, `program*`
    - `situs_lokasi`: `nama`, `alamat`, `kota`, `lat`, `lng` (decimal 10,7 nullable), `maps_url`, `jam_buka*`
    - `situs_testimoni`: `nama`, `peran*`, `isi*`, `foto`
    - `situs_faq`: `pertanyaan*`, `jawaban*`
  - **Trait `Dwibahasa`:** `teks(string $kolom, ?string $locale = null): ?string`. Mengembalikan `{$kolom}_{$locale}`, jatuh ke `{$kolom}_id` bila kosong atau spasi saja. `$locale` default `app()->getLocale()`.
  - **Scope** `scopeTampil($q)` (where tampil=1, orderBy urutan, id) pada semua model daftar.
  - **`Pengaturan`:**
    - `Pengaturan::ambil(string $kunci, ?string $default = null): ?string` (di-cache);
    - `Pengaturan::simpan(array $pasangan): void` (hapus cache);
    - kunci tetap: `wa_nomor`, `wa_pesan_id`, `wa_pesan_en`, `hero_judul_id`, `hero_judul_en`, `hero_sub_id`, `hero_sub_en`, `hero_cta_id`, `hero_cta_en`, `instagram`, `tiktok`, `youtube`, `facebook`, `email`, `alamat`, `seo_judul_id`, `seo_judul_en`, `seo_deskripsi_id`, `seo_deskripsi_en`, `og_gambar`.
  - **`KontenSitus::waUrl(?string $locale = null): ?string`:** `https://wa.me/{nomor digit, 08… → 628…}?text={urlencode pesan}`. Mengembalikan `null` bila nomor kosong.
  - **`KontenSitus::lupakanCache(): void`.**
  - **`GambarKonten::simpan(UploadedFile $f, string $folder, int $lebarMaks = 1920): string`:**
    - disk `public`, mengembalikan path relatif;
    - diperkecil dengan GD bila lebih lebar;
    - simpan WebP kualitas 82, PNG transparan tetap PNG;
    - `GambarKonten::aturan(): array` = `['image','mimes:jpg,jpeg,png,webp','max:10240']`.
  - **`Kompetisi`:** slug dibuat dari `nama_id` saat dibuat bila kosong, unik (`-2`, `-3`). Route key `slug`.

- [ ] **Step 1: Tulis tes yang gagal**

```php
test('teks EN kosong jatuh ke ID', function () {
    $f = Faq::create(['pertanyaan_id' => 'Usia berapa?', 'pertanyaan_en' => '  ', 'jawaban_id' => '6 tahun', 'urutan' => 1, 'tampil' => true]);
    expect($f->teks('pertanyaan', 'en'))->toBe('Usia berapa?')
        ->and($f->teks('pertanyaan', 'id'))->toBe('Usia berapa?');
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
    Pengaturan::simpan(['wa_nomor' => '']);
    expect(KontenSitus::waUrl())->toBeNull();
});

test('slug kompetisi dibuat otomatis dan unik', function () {
    $a = Kompetisi::create(['nama_id' => 'CROC 2026']);
    $b = Kompetisi::create(['nama_id' => 'CROC 2026']);
    expect($a->slug)->toBe('croc-2026')->and($b->slug)->toBe('croc-2026-2');
});

test('gambar lebar diperkecil ke 1920 px', function () {
    Storage::fake('public');
    $path = GambarKonten::simpan(UploadedFile::fake()->image('besar.jpg', 4000, 3000), 'kursus');
    [$w] = getimagesize(Storage::disk('public')->path($path));
    expect($w)->toBe(1920);
});

test('menghapus kompetisi ikut menghapus foto dan juara', function () { /* buat kompetisi + 1 foto + 1 juara, delete, expect count 0 */ });
```

- [ ] **Step 2: Jalankan dan pastikan gagal** (`php artisan test --filter=KontenSitusModelTest`).

- [ ] **Step 3: Implementasi** sesuai Interfaces. `KontenSitusContohSeeder` mengisi setiap tabel 2–4 baris berawalan `[CONTOH]`, dengan aset dari `public/images`. Seeder ini tidak dipanggil `DatabaseSeeder` di produksi: panggil hanya bila `app()->isLocal()`.

- [ ] **Step 4: Jalankan tes** (`php artisan test`). Expected: semua PASS.

- [ ] **Step 5: Commit (jika pengguna minta)**

---

### Task 4: Panel "Konten Website"

**Files:**
- Create: `app/Support/JenisKonten.php` (registri definisi jenis daftar)
- Create: `app/Http/Controllers/Konten/{DaftarKontenController,KompetisiController,PengaturanSitusController}.php`
- Create: `resources/views/konten/{index,daftar,form,kompetisi/index,kompetisi/form,pengaturan}.blade.php`
- Modify: `routes/web.php` (grup dari Task 2)
- Test: `tests/Feature/PanelKontenTest.php`

**Interfaces:**
- Consumes: model, `GambarKonten`, `KontenSitus::lupakanCache()` (Task 3), grup rute dan role (Task 2).
- Produces:
  - **`JenisKonten::semua(): array`.** Kunci `angka|keunggulan|kursus|belajar|metode|mitra|lokasi|testimoni|faq` → `['model' => class, 'judul' => 'Kenapa Pilih Kami', 'kolom' => [nama => ['tipe' => teks|teks_panjang|dwibahasa|dwibahasa_panjang|gambar|angka|url|desimal, 'wajib' => bool]], 'filter' => ['jenis' => 'belajar']?]`.
  - **Rute:**
    - `konten.index` (GET `/internal/konten-website`, ringkasan semua jenis);
    - `konten.daftar.{index,store,update,destroy,urutan}` dengan parameter `{jenis}` (whereIn jenis registri);
    - `konten.kompetisi.*` (resource + `foto.store`, `foto.destroy`, `juara.store`, `juara.destroy`);
    - `konten.pengaturan.{edit,update}`.
  - Setiap simpan, hapus, atau ubah urutan memanggil `KontenSitus::lupakanCache()` dan dicatat ke activity log seperti modul lain.

- [ ] **Step 1: Tulis tes yang gagal**

```php
beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->m = User::factory()->create(['role' => 'marketing']);
});

test('marketing menambah FAQ dua bahasa', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'faq'), [
        'pertanyaan_id' => 'Mulai usia berapa?', 'pertanyaan_en' => 'From what age?',
        'jawaban_id' => 'Mulai 6 tahun.', 'jawaban_en' => '', 'tampil' => 1,
    ])->assertSessionHasNoErrors()->assertRedirect();
    expect(Faq::sole()->teks('jawaban', 'en'))->toBe('Mulai 6 tahun.');
});

test('isian ID wajib, EN opsional', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'faq'), ['pertanyaan_en' => 'x'])
        ->assertSessionHasErrors(['pertanyaan_id', 'jawaban_id']);
});

test('unggahan terlalu besar atau HEIC ditolak dengan pesan', function () {
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'mitra'), [
        'nama' => 'SDN 1', 'logo' => UploadedFile::fake()->create('logo.heic', 200, 'image/heic'),
    ])->assertSessionHasErrors('logo');
    $this->actingAs($this->m)->post(route('konten.daftar.store', 'mitra'), [
        'nama' => 'SDN 1', 'logo' => UploadedFile::fake()->image('logo.jpg')->size(11000),
    ])->assertSessionHasErrors('logo');
});

test('jenis yang tidak terdaftar 404', function () {
    $this->actingAs($this->m)->get('/internal/konten-website/users')->assertNotFound();
});

test('urutan bisa diubah', function () { /* 3 faq, post konten.daftar.urutan dengan ids terbalik, expect urutan baru */ });

test('kompetisi dengan foto dan juara', function () { /* store kompetisi, foto.store 2 gambar fake, juara.store, expect relasi */ });

test('pengaturan WA tersimpan dan cache situs dibersihkan', function () {
    Pengaturan::ambil('wa_nomor');
    $this->actingAs($this->m)->put(route('konten.pengaturan.update'), ['wa_nomor' => '081234567890'])->assertRedirect();
    expect(Pengaturan::ambil('wa_nomor'))->toBe('081234567890');
});

test('role lain tidak bisa membuka panel konten', function () {
    foreach (['admin_cabang', 'instruktur', 'bendahara'] as $role) {
        $u = User::factory()->create(['role' => $role]);
        $this->actingAs($u)->get(route('konten.index'))->assertForbidden();
    }
});

test('daftar kosong menampilkan pesan kosong', function () {
    $this->actingAs($this->m)->get(route('konten.daftar.index', 'testimoni'))
        ->assertOk()->assertSee('Belum ada testimoni');
});
```

- [ ] **Step 2: Jalankan dan pastikan gagal.**

- [ ] **Step 3: Implementasi**
  - Gaya tampilan mengikuti halaman internal yang ada (misalnya `resources/views/aset/index.blade.php`): tabel, modal Alpine, SweetAlert2 konfirmasi hapus via `konfirmasi.js`.
  - Isian dwibahasa tampil berdampingan: kolom "Indonesia" (wajib) dan "English (opsional)".
  - Pratinjau gambar sebelum unggah.
  - Ubah urutan dengan tombol naik/turun, tanpa drag library.
  - Tombol "Lihat di website" ke halaman publik terkait.
  - Pesan sukses dan gagal memakai pola flash yang ada.

- [ ] **Step 4: Jalankan tes** (`php artisan test`). Expected: semua PASS.

- [ ] **Step 5: Cek manual** sebagai marketing: tambah, ubah, hapus setiap jenis, unggah foto, ubah urutan. Cek tampilan di lebar 375px.

- [ ] **Step 6: Commit (jika pengguna minta)**

---

### Task 5: `DESIGN.md` (transkripsi arah desain)

**Files:**
- Create: `DESIGN.md` di akar proyek
- Modify: `CLAUDE.md`. Buat jika belum ada, dengan blok pointer antislop sesuai skill `antislop`. Minta izin pengguna dulu (aturan wizard antislop).

**Interfaces:**
- Produces nilai yang dipakai Task 6–9:
  - token warna (2–3 inti + 1 aksen) dengan hex dari banner/poster;
  - font judul dan teks (self-host via `@fontsource/*`, bukan CDN) beserta alasannya;
  - radius, bayangan, motif identitas, dial, aturan gerak di HP.

- [ ] **Step 1:** Baca skill `antislop` dan `antislop-ui`. Ambil warna dari `banner-hero.png` dan `referensi-instagram-*.png` dengan GD: rata-rata area latar biru, kuning judul, mata oranye maskot, ungu logo.
- [ ] **Step 2: Tulis `DESIGN.md`.** Isinya:
  - identitas (sekolah robotik anak, ceria dan berani seperti poster IG);
  - palet dengan hex dan peran: biru tua = latar dominan, kuning = aksen CTA tunggal, putih/krem = permukaan, ungu hanya di logo;
  - tipografi (judul tebal membulat seperti poster, misalnya Fredoka atau Baloo 2; teks Poppins sesuai mockup), dengan alasan satu baris;
  - motif identitas (garis sirkuit/hexagon dari banner, dipakai sebagai pemisah bagian, bukan latar penuh);
  - dial `ENERGY 3 / RHYTHM 2 / MOTION 3`;
  - komposisi tiap bagian beranda yang berbeda-beda (spec 5.11);
  - alasan R-01/R-07 untuk biru-cyan dan pola sirkuit.
- [ ] **Step 3:** Cek kontras setiap pasangan warna teks/latar dengan `contrast-check.py` dari skill `antislop-human` (atau hitung rasio WCAG). Semua ≥ 4.5:1 untuk teks normal. Catat hasilnya di `DESIGN.md`.
- [ ] **Step 4:** Tunjukkan ringkasan `DESIGN.md` ke pengguna dan minta koreksi. Ini arah desain mereka, saya hanya merapikan.
- [ ] **Step 5: Commit (jika pengguna minta)**

---

### Task 6: Halaman publik (Blade, dua bahasa, SEO)

**Files:**
- Modify: `routes/situs.php` (ganti placeholder)
- Create:
  - `app/Http/Middleware/AturBahasaSitus.php`;
  - `app/Http/Controllers/Situs/{BerandaController,KursusController,KompetisiController,ProgramSekolahController,TentangController,SitemapController}.php`;
  - `resources/views/situs/layout.blade.php`;
  - `resources/views/situs/partials/{navbar,footer,cta-wa,seo}.blade.php`;
  - `resources/views/situs/beranda/*.blade.php` (satu partial per bagian);
  - `resources/views/situs/{kursus,kompetisi/index,kompetisi/show,program-sekolah,tentang-kami}.blade.php`.
- Create: `lang/id/situs.php`, `lang/en/situs.php`
- Delete: `resources/views/situs/sementara.blade.php`
- Test: `tests/Feature/SitusPublikTest.php`

**Interfaces:**
- Consumes: model dan `KontenSitus` (Task 3), token dari `DESIGN.md` (Task 5).
- Produces:
  - **Rute bernama:** `situs.beranda`, `situs.kursus`, `situs.kompetisi`, `situs.kompetisi.show` (`{kompetisi:slug}`), `situs.program-sekolah`, `situs.tentang`. Masing-masing juga versi EN dengan nama berawalan `en.` (`en.situs.beranda`, …) di `/en/...`, plus `situs.sitemap` (`/sitemap.xml`).
  - **Helper `situs_route(string $nama, array $param = [], ?string $locale = null): string`.** Memilih nama `en.` bila locale `en`. Dipakai juga untuk tautan pengalih bahasa ke halaman yang sama.
  - **Penanda pulau:** `<div data-pulau="hero|angka|kursus|peta|galeri" data-props='@json(...)'>`. Isinya HTML lengkap sebagai cadangan, dikonsumsi Task 7–9.

- [ ] **Step 1: Tulis tes yang gagal**

```php
beforeEach(fn () => Pengaturan::simpan(['wa_nomor' => '081234567890', 'wa_pesan_id' => 'Halo', 'hero_judul_id' => 'Belajar Robotik', 'hero_judul_en' => 'Learn Robotics']));

test('semua halaman publik ID dan EN tampil', function () {
    $k = Kompetisi::create(['nama_id' => 'CROC 2026', 'tampil' => true]);
    foreach (['/', '/kursus', '/kompetisi', "/kompetisi/{$k->slug}", '/program-sekolah', '/tentang-kami'] as $p) {
        $this->get($p)->assertOk()->assertSee('lang="id"', false);
        $this->get('/en'.($p === '/' ? '' : $p))->assertOk()->assertSee('lang="en"', false);
    }
});

test('beranda EN memakai teks EN, fallback ke ID bila kosong', function () {
    Faq::create(['pertanyaan_id' => 'Usia berapa?', 'jawaban_id' => '6 tahun', 'tampil' => true]);
    $this->get('/en')->assertSee('Learn Robotics')->assertSee('Usia berapa?');
});

test('bagian tanpa isi tidak dirender', function () {
    $this->get('/')->assertDontSee('id="testimoni"', false)->assertDontSee('id="faq"', false)->assertDontSee('id="angka"', false);
    Testimoni::create(['nama' => 'Ibu Rina', 'isi_id' => 'Anak saya senang', 'tampil' => true]);
    $this->get('/')->assertSee('id="testimoni"', false);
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
        ->assertSee('hreflang="en" href="'.url('/en/kursus').'"', false)
        ->assertSee('hreflang="id" href="'.url('/kursus').'"', false)
        ->assertSee('property="og:title"', false);
});

test('pengalih bahasa menunjuk halaman yang sama', function () {
    $this->get('/tentang-kami')->assertSee('href="'.url('/en/tentang-kami').'"', false);
});

test('kompetisi tersembunyi dan slug salah 404', function () {
    $k = Kompetisi::create(['nama_id' => 'Rahasia', 'tampil' => false]);
    $this->get("/kompetisi/{$k->slug}")->assertNotFound();
    $this->get('/kompetisi/tidak-ada')->assertNotFound();
});

test('sitemap berisi halaman ID dan EN', function () {
    $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')
        ->assertSee(url('/en/kursus'), false);
});

test('halaman publik tidak memuat bundel internal', function () {
    $this->get('/')->assertDontSee('resources/js/app.js', false);
});

test('tidak ada em dash di teks antarmuka situs', function () {
    $isi = collect(File::allFiles(resource_path('views/situs')))->map->getContents()->implode('')
        . File::get(lang_path('id/situs.php')) . File::get(lang_path('en/situs.php'));
    expect($isi)->not->toContain('—');
});
```

- [ ] **Step 2: Jalankan dan pastikan gagal.**

- [ ] **Step 3: Implementasi**
  - **Middleware `AturBahasaSitus`:** set locale dari awalan URL dan `Carbon::setLocale`.
  - **Data per halaman** diambil dengan `Cache::remember` (tag `situs` bila driver mendukung, kalau tidak kunci tetap yang dihapus `lupakanCache`).
  - **Isi beranda** sesuai urutan spec 5.2. Komposisi tiap bagian mengikuti `DESIGN.md`.
  - **Navbar:**
    - hanya tautan ke 4 halaman yang ada (R-24);
    - menu HP buka/tutup dengan tombol, `aria-expanded`, tutup dengan Escape;
    - tombol "Coba Kelas Gratis" menuju WA.
  - **FAQ** memakai `<details>`/`<summary>` (bisa dengan keyboard tanpa JS).
  - **SEO:**
    - JSON-LD `EducationalOrganization` di beranda;
    - meta dan og dari `Pengaturan`, fallback teks dari `lang`.
  - **CSS sementara:** sampai Task 7, halaman memakai CSS situs minimal dari entry `site.css`. Jika Task 7 belum ada, `@vite` untuk entry situs ditambahkan di Task 7. Tes di atas tidak bergantung pada CSS.

- [ ] **Step 4: Jalankan tes** (`php artisan test`). Expected: semua PASS.

- [ ] **Step 5: Commit (jika pengguna minta)**

---

### Task 7: Entry Vite situs dan infrastruktur pulau React

**Files:**
- Modify: `package.json` (dependensi Tech Stack + `@fontsource/<font dari DESIGN.md>`), `vite.config.js`
- Create:
  - `resources/css/site.css` (`@config "../../tailwind.site.config.js";` + `@tailwind ...`);
  - `tailwind.site.config.js` (content: `resources/views/situs/**`, `resources/js/site/**`; token dari `DESIGN.md`);
  - `resources/js/site/main.jsx`;
  - `resources/js/site/pasang-pulau.js`;
  - `resources/js/site/kemampuan.js`.
- Modify: `resources/views/situs/layout.blade.php` (`@vite(['resources/css/site.css','resources/js/site/main.jsx'])`), `tailwind.config.js` (pastikan `resources/views/situs/**` dan `resources/js/site/**` **tidak** di-scan internal)

**Interfaces:**
- Produces:
  - **`pasangPulau(nama: string, muat: () => Promise<{default: Component}>)`:**
    - mencari `[data-pulau=nama]`;
    - memuat komponen secara lazy saat elemen mendekati viewport (IntersectionObserver, rootMargin 200px);
    - `createRoot` mengganti isi cadangan;
    - error saat memuat atau render → isi cadangan dibiarkan dan error dicatat ke `console.warn`.
  - **`kemampuan.js`:**
    - `bolehWebGL(): boolean`: false bila lebar < 768, `prefers-reduced-motion`, `navigator.hardwareConcurrency <= 4`, `deviceMemory <= 4`, atau konteks WebGL gagal dibuat;
    - `gerakMinimal(): boolean`.

- [ ] **Step 1: Tes build.** Tambahkan tes Pest `SitusAsetTest`. Setelah `npm run build`, `public/build/manifest.json` memuat `resources/js/site/main.jsx` dan `resources/css/site.css`, dan chunk `main.jsx` < 60 kB gzip (three.js harus di chunk terpisah). Tes di-skip bila manifest tidak ada.
- [ ] **Step 2:** `npm install` dependensi, lalu konfigurasi `@vitejs/plugin-react` dan input Vite.
- [ ] **Step 3:** Implementasi `pasangPulau` dan `kemampuan`. Pasang pulau kosong `hero` yang hanya menambah class untuk uji cepat.
- [ ] **Step 4:** Run `npm run build`, lalu `php artisan test`. Expected: PASS. Ukuran CSS internal `app-*.css` tidak berubah lebih dari ±1 kB dibanding sebelum task.
- [ ] **Step 5:** Cek di browser: halaman situs tanpa error console, halaman internal tidak memuat chunk situs.
- [ ] **Step 6: Commit (jika pengguna minta)**

---

### Task 8: Hero dengan maskot 3D

**Files:**
- Create: `resources/js/site/pulau/Hero.jsx`, `resources/js/site/pulau/hero/Maskot.jsx`, `resources/js/site/pulau/hero/LatarSirkuit.jsx`
- Modify: `resources/views/situs/beranda/hero.blade.php` (cadangan: judul, sub, CTA, `<img>` maskot dari banner, dipotong dan disimpan ke `public/images/situs/maskot.webp`)

**Interfaces:**
- Consumes: `pasangPulau`, `bolehWebGL`, `gerakMinimal` (Task 7). Props `{judul, sub, ctaTeks, ctaUrl}` dari Blade.
- Produces: pulau `hero`.

- [ ] **Step 1:** Bangun `Maskot.jsx` dari geometri three.js sesuai `banner-hero.png`:
  - kepala kapsul abu-abu dengan panel atas;
  - dua antena hitam berujung bola;
  - mata oranye bercincin hitam dengan kilau;
  - senyum hitam bersudut;
  - badan abu-abu bersudut dan kaki pendek.
  - Material `MeshStandardMaterial`, tanpa tekstur eksternal, < 5.000 segitiga.
- [ ] **Step 2: Interaksi.** Kepala dan mata mengikuti kursor (lerp). Antena bergoyang halus. Saat discroll keluar hero, maskot berputar sedikit dan mengecil (GSAP ScrollTrigger). `frameloop="demand"` saat tidak terlihat. DPR maks 1.5.
- [ ] **Step 3: Cadangan.** Bila `!bolehWebGL()`, tidak memuat chunk three.js, tetap `<img>` maskot dengan animasi CSS ringan (nonaktif saat `gerakMinimal()`). Konten teks hero selalu HTML dari server, bukan dari React.
- [ ] **Step 4: Verifikasi.**
  - Screenshot headless Edge di 1440px dan 375px.
  - Paksa WebGL gagal (`--disable-gpu --disable-webgl`) → cadangan tampil, tanpa error yang tak tertangani.
  - Tab Performance: hero idle < 5% CPU setelah 5 detik tanpa interaksi.
- [ ] **Step 5: CHECKPOINT PENGGUNA.** Kirim screenshot maskot 3D, lalu tunggu persetujuan atau koreksi sebelum lanjut (spec 5.11, R-23).
- [ ] **Step 6: Commit (jika pengguna minta)**

---

### Task 9: Pulau interaktif lain dan gerak scroll

**Files:**
- Create: `resources/js/site/pulau/{Angka,JalurKursus,Peta,Galeri}.jsx`, `resources/js/site/gerak.js`
- Modify: partial beranda dan halaman detail terkait

**Interfaces:**
- Consumes: `pasangPulau`, `gerakMinimal`, props JSON dari Blade (Task 6).
- Produces:
  - **`Angka`:** angka berhitung naik sekali saat terlihat. Nilai akhir selalu sudah ada di HTML cadangan.
  - **`JalurKursus`:** tab level dengan `role="tablist"`, panah kiri/kanan, dan `aria-selected`. Level tampil sebagai jalur naik. Tanpa JS, semua level tampil berurutan.
  - **`Peta`:** Leaflet + tile OpenStreetMap (atribusi wajib), penanda per lokasi dengan popup alamat dan tautan Google Maps. Lokasi tanpa koordinat hanya tampil di daftar. Gagal memuat tile → daftar lokasi tetap ada.
  - **`Galeri`:** lightbox untuk foto kompetisi, buka/tutup dengan Escape, fokus terkunci di dalamnya, navigasi panah.
  - **`gerak.js`:** reveal dan pin bagian sesuai `DESIGN.md` dengan GSAP ScrollTrigger, satu jenis gerak per bagian dan alasannya ditulis di komentar. Tidak aktif saat `gerakMinimal()`.

- [ ] **Step 1:** Implementasikan setiap pulau dengan cadangan HTML yang setara isinya.
- [ ] **Step 2:** `npm run build`, lalu `php artisan test` PASS.
- [ ] **Step 3:** Klik satu per satu di 1440px dan 375px (tab kursus dengan mouse dan keyboard, peta, galeri, menu HP, FAQ, semua CTA). Catat hasilnya untuk Task 10.
- [ ] **Step 4: Commit (jika pengguna minta)**

---

### Task 10: Verifikasi, Delivery Gate antislop, dan paket deploy

**Files:**
- Create: `anti-slop/gate-001-2026-12-xx.md` (laporan PASS/FAIL)
- Modify: `DEPLOY_RUNBOOK.md` (gitignored; bagian deploy situs publik)
- Output: `C:\Users\ayura\Downloads\build.zip` (path dengan garis miring maju, dibuat dengan PHP ZipArchive)

- [ ] **Step 1:** Jalankan `php artisan test` (semua PASS) dan `npm run build` (tanpa warning chunk > 500 kB di luar chunk three.js).
- [ ] **Step 2: Lighthouse mobile untuk `/`** dengan `npx lighthouse http://127.0.0.1:8000/ --form-factor=mobile` dan `CHROME_PATH` ke Edge. Target Performance ≥ 70, Accessibility ≥ 90, SEO ≥ 90. Di bawah target → perbaiki dulu.
- [ ] **Step 3: Delivery Gate antislop** (4 blok) untuk situs publik dan panel konten. Setiap PASS disertai bukti: daftar klik dari Task 9, hasil kontras dari Task 5, grep em dash, cek overflow 320/375/768/1440. Ada FAIL → perbaiki, lalu ulangi.
- [ ] **Step 4:** Perbarui `DEPLOY_RUNBOOK.md`:
  - `git pull`;
  - `php artisan migrate --force`;
  - `php artisan myrobo:siapkan-produksi`;
  - `php artisan optimize`;
  - unggah `build.zip` ke `public_html`, lalu `rm -rf build && unzip -q build.zip`;
  - salin `public/robots.txt` ke `public_html/robots.txt`;
  - buat akun marketing;
  - isi Pengaturan (nomor WA dan lainnya).
  - Ingatkan: jangan jalankan `KontenSitusContohSeeder` di produksi.
- [ ] **Step 5:** Buat `build.zip` (hapus `public/hot` dulu, kembalikan sesudahnya).
- [ ] **Step 6:** Laporkan ke pengguna: ringkasan, laporan gate, langkah deploy. Commit atau push hanya bila diminta.
