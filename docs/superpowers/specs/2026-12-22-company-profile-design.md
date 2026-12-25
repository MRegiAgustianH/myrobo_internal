# Rancangan: Company Profile & Landing Page MyRobo + CMS

Tanggal: 22 Desember 2026
Status: draf, menunggu persetujuan

## 1. Maksud dan alasan

MyRobo School of Robotics belum punya website publik di officialmyrobo.com.
Saat ini domain itu langsung mengarah ke halaman login sistem internal. Bio
Instagram @myrobo_official akan diganti mengarah ke officialmyrobo.com.

Tujuan website:
- **Orang tua** (sebagian besar membuka dari HP, sering lewat link di
  Instagram atau WhatsApp) tertarik dan menghubungi admin untuk **kelas
  trial gratis**.
- **Sekolah** melihat program ekstrakurikuler, daftar sekolah mitra, dan
  prestasi, lalu menghubungi admin untuk kerja sama.
- Menampilkan citra MyRobo yang modern dan "teknologi" lewat bagian
  interaktif 3D, sesuai gaya visual Instagram (biru tua, kuning, cyan,
  maskot robot abu-abu bermata oranye).

Konten diisi dan diperbarui sendiri oleh tim lewat panel admin, oleh role
baru **marketing**, tanpa bantuan programmer.

## 2. Tujuan, non-tujuan, anti-tujuan

**Tujuan**
- Website publik dua bahasa (Indonesia default, Inggris) di
  `officialmyrobo.com/`.
- Beranda panjang interaktif dan beberapa halaman detail.
- Semua tombol ajakan ("GRATIS Kelas Pertama", "Daftar Sekarang", "Hubungi
  Kami") membuka **WhatsApp admin** dengan pesan pembuka terisi.
- Panel "Konten Website" di sistem internal untuk role marketing, superadmin,
  dan admin.
- Sistem internal pindah ke `officialmyrobo.com/internal`.

**Non-tujuan (versi ini)**
- Formulir pendaftaran, pendataan calon siswa (leads), dan pembayaran online.
- Blog atau artikel.
- Penarikan otomatis postingan Instagram. Instagram hanya referensi gaya dan
  sumber aset yang diunggah manual.
- Login atau akun untuk pengunjung publik.

**Anti-tujuan (gagal walaupun "jalan")**
- Halaman berat atau lambat di HP Android kelas menengah. Efek 3D tidak
  boleh membuat halaman patah-patah atau menghabiskan baterai.
- Isi teks tidak terbaca Google, misalnya kalau seluruh halaman hanya
  dirender JavaScript di browser.
- Sistem internal yang sedang dipakai rusak karena perpindahan ke
  `/internal`: tombol mati, link lama 404, atau sesi login hilang.
- Bagian kosong atau bolong ketika konten Inggris belum diisi.
- Marketing bisa melihat data internal lain (keuangan, siswa, dan
  sebagainya).

## 3. Batasan

- **Hosting:** Rumahweb cPanel, PHP 8.3, MariaDB 10.11.
  - Tidak ada Node.js di server, dan `proc_open` mati.
  - Deploy: `git pull` + `php artisan optimize` (+ `migrate --force`).
  - Hasil build Vite dibuat di laptop dan diunggah sebagai `build.zip` ke
    `public_html`. Lihat catatan hosting dan DEPLOY_RUNBOOK.
- **Satu aplikasi Laravel 12, satu database.** Website publik dan sistem
  internal berbagi kode, database, dan folder `storage` (gambar konten
  disimpan di disk `public`).
- **Tampilan internal tetap Blade + Tailwind 3 + Alpine.** React hanya untuk
  website publik.
- **Tes:** Pest di database `myrobo_test`. Seluruh suite yang ada (189 tes)
  harus tetap lulus.
- **Larangan di produksi:** tidak boleh `migrate:fresh`, `refresh`,
  `rollback`, atau `db:seed`. Migrasi baru harus aman dijalankan pada data
  yang ada.

## 4. Pendekatan yang dipertimbangkan

1. **Laravel Blade merender halaman + "pulau" React untuk bagian
   interaktif (DIPILIH).**
   - HTML lengkap dari server, sehingga terbaca Google dan cepat tampil.
   - React + Three.js hanya dipasang di bagian tertentu: hero 3D, tab kursus,
     peta lokasi, dan animasi.
   - Build di laptop, cocok dengan hosting tanpa Node.
   - Kekurangan: dua gaya kode (Blade dan React) di bagian publik.
2. **Inertia + React (SPA penuh).**
   - Satu gaya kode React.
   - Supaya terbaca Google butuh SSR yang memerlukan proses Node di server,
     dan itu tidak tersedia. Ditolak.
3. **Situs statis terpisah (Next.js export / Astro) yang menarik konten
   dari API Laravel.**
   - Setiap perubahan konten harus build ulang dan unggah ulang, padahal
     marketing harus bisa mengubah konten tanpa programmer. Ditolak.

Untuk struktur halaman, **beranda panjang + halaman detail** dipilih. Isi
beranda panjang saja akan berat dan sulit dibagikan per topik. Pisah
total kehilangan pengalaman scroll interaktif.

## 5. Yang sudah diputuskan

### 5.1 Struktur alamat

| Alamat | Isi |
|---|---|
| `/` | Beranda (ID) |
| `/kursus` | Semua level kursus, satu halaman (anchor per level, tanpa halaman detail per level) |
| `/kompetisi` | Daftar kompetisi dan prestasi |
| `/kompetisi/{slug}` | Detail satu kompetisi: galeri, daftar juara |
| `/program-sekolah` | Program ekstrakurikuler dan daftar sekolah mitra |
| `/tentang-kami` | Profil, lokasi (peta), kontak |
| `/en`, `/en/kursus`, dst. | Versi Inggris, slug sama |
| `/internal/...` | Seluruh sistem internal (login, dashboard, semua menu) |
| `/storage/...` | Tetap di akar (gambar) |

- Slug kompetisi satu untuk kedua bahasa, dibuat dari nama ID, unik, dan
  bisa diubah di panel.
- Pengalih bahasa (bendera) di navbar pindah ke halaman yang sama dalam
  bahasa lain.
- Setiap halaman punya `<link rel="alternate" hreflang>` untuk ID dan EN.

### 5.2 Beranda (urutan bagian)

Mockup pengguna dan referensi ada di folder
`assets/2026-12-22-company-profile/`:
- `mockup-1` s.d. `mockup-6`: wireframe beranda dari pengguna. Navbar + hero
  memakai banner, kartu krem di latar biru tua, kursus dengan tab level,
  CTA trial krem, FAQ, footer krem.
- `banner-hero.png` (3840×1920): banner resmi dengan logo dan maskot. Ini
  rujukan bentuk dan warna maskot 3D dan gaya hero.
- `referensi-instagram-1..4`: gaya poster Instagram, yaitu judul tebal
  membulat putih/kuning, biru tua, maskot robot biru-putih, foto kegiatan.
- Logo yang sudah ada di repo: `public/images/applogo.png`.

Urutan bagian mengikuti mockup dan diperkaya:
1. **Navbar:** logo, Kursus, Program Sekolah, Kompetisi, Tentang Kami,
   tombol "GRATIS Kelas Pertama" (WhatsApp), pengalih bahasa.
2. **Hero:** maskot robot MyRobo 3D yang bereaksi pada kursor atau sentuhan
   dan scroll, latar biru dengan pola sirkuit/hexagon, judul, sub-judul,
   tombol WhatsApp.
3. **Angka:** jumlah siswa, sekolah mitra, juara, tahun berdiri. Berhitung
   naik saat terlihat.
4. **Kenapa Pilih Kami:** 4 kartu.
5. **Kursus Kami:** tab per level (Basic Novice, Novice, Advanced Beginner,
   Advanced). Isinya gambar, deskripsi, usia, dan link ke `/kursus`.
6. **Belajar Apa Saja di MyRobo:** 4 kartu. **Metode Pembelajaran:** 3
   kartu.
7. **Prestasi terbaru:** 3–4 terbaru, link ke `/kompetisi`.
8. **Sekolah mitra:** logo berjalan, link ke `/program-sekolah`.
9. **Lokasi:** peta dan daftar lokasi.
10. **Testimoni** (tampil hanya jika ada isinya).
11. **Coba Kelas Trial Gratis:** tombol WhatsApp.
12. **FAQ:** akordeon.
13. **Footer:** logo, media sosial, lokasi, kontak.

Bagian yang belum punya konten disembunyikan, bukan ditampilkan kosong.

### 5.3 WhatsApp

- Nomor admin dan teks pesan pembuka (ID dan EN) diatur di panel konten.
- Link: `https://wa.me/<nomor>?text=<pesan>`.
- Satu nomor untuk semua tombol. Nomor per cabang bisa menyusul.

### 5.4 Dua bahasa

- **Teks antarmuka tetap** (label menu, judul bagian bawaan) memakai file
  terjemahan Laravel `lang/id` dan `lang/en`.
- **Konten dari panel:** setiap kolom teks punya isian ID (wajib) dan EN
  (opsional). Jika EN kosong, tampil teks ID.

### 5.5 Panel "Konten Website" (di `/internal`)

Menu baru di sidebar internal. Pengelola konten dan isiannya:

| Pengelola | Isian |
|---|---|
| Pengaturan umum | Nomor WA, pesan WA (ID/EN), media sosial (Instagram, TikTok, YouTube, Facebook), email, alamat utama, judul dan deskripsi SEO (ID/EN), gambar untuk dibagikan (og:image) |
| Hero | Judul, sub-judul (ID/EN), teks tombol |
| Angka | Label (ID/EN), nilai, akhiran (mis. "+"), urutan |
| Kenapa Pilih Kami | Ikon/gambar, judul, deskripsi (ID/EN), urutan |
| Kursus | Nama level, usia, deskripsi, poin materi (ID/EN), gambar, urutan, tampil/sembunyi |
| Belajar Apa Saja / Metode | Gambar, judul, deskripsi (ID/EN), jenis, urutan |
| Kompetisi & Prestasi | Nama event, tanggal, lokasi, deskripsi (ID/EN), galeri foto, daftar juara (nama siswa, peringkat, kategori), tampil di beranda |
| Sekolah mitra | Nama, logo, kota, jenis program, urutan, tampil/sembunyi |
| Lokasi | Nama, alamat, kota, koordinat (lat/long), link Google Maps, jam buka |
| Testimoni | Nama, peran (orang tua siswa X), isi (ID/EN), foto, urutan |
| FAQ | Pertanyaan, jawaban (ID/EN), urutan |

- **Sekolah mitra, lokasi, dan angka adalah tabel konten tersendiri.** Tidak
  ditautkan ke tabel internal `sekolahs`/`cabangs`/`pesertas`. Alasannya:
  marketing tidak boleh melihat data internal, tidak semua sekolah mitra
  mau atau perlu ditampilkan, dan nama untuk publik bisa berbeda. Angka
  diketik manual. (Keputusan perancang.)
- **Nama juara:** teks biasa (nama lengkap) dengan foto opsional, sama
  seperti yang sudah dipublikasikan di Instagram. Tidak ditautkan ke data
  siswa internal. (Keputusan perancang.)
- Setiap daftar bisa diurutkan dan diatur tampil/sembunyi.
- Gambar diunggah dan diperkecil otomatis.
- Perubahan langsung tampil di website. Jika halaman di-cache, cache
  dibersihkan saat konten disimpan.

### 5.6 Role marketing

- Role baru `marketing`, mengikuti pola `manajer_inventaris`:
  - nilai enum baru di kolom `users.role`;
  - modul permission baru `konten-website`;
  - dashboard sederhana.
- Marketing hanya melihat dan mengelola modul `konten-website`. Tidak bisa
  melihat menu lain.
- Superadmin dan admin juga bisa mengelola konten. Bawaan untuk
  `admin_cabang` dan role lain: tidak punya akses, karena konten website
  berlaku untuk seluruh MyRobo, bukan per cabang. Superadmin bisa
  membukanya lewat menu Hak Akses yang sudah ada. (Keputusan perancang.)
- Role baru ditambahkan ke `Permission::roles()` dan `Permission::bawaan()`,
  serta ke perintah `myrobo:siapkan-produksi` supaya izinnya terbentuk di
  server.

### 5.7 Pemindahan sistem internal ke `/internal`

- Semua rute di `routes/web.php` dan `routes/auth.php` diberi awalan
  `/internal`. Nama rute tetap sama, jadi pemanggilan `route('...')` tidak
  berubah.
- **Alamat yang ditulis langsung** di JavaScript/Blade diganti dengan
  `route()` atau awalan yang benar. Contoh yang sudah ditemukan:
  - `jadwal/index.blade.php`: `/jadwal/${id}`, `/absensi/jadwal/${id}`;
  - `absensi/rekap-filter.blade.php`: `/absensi/${id}`,
    `/absensi-instruktur/${id}`.
  - Builder wajib mencari semua yang lain.
- **Pengalihan alamat lama:** alamat lama internal (`/login`, `/dashboard`,
  `/jadwal...`, dan seterusnya) dialihkan permanen (301) ke `/internal/...`.
  Bookmark dan link WhatsApp lama tetap jalan. Alamat publik baru tidak
  boleh bentrok dengan alamat lama.
- Pengalihan 301 hanya untuk permintaan GET. POST/PUT/DELETE ke alamat
  lama tidak dialihkan: tidak ada integrasi luar, webhook, atau QR di PDF
  yang memakai alamat internal (sudah dicek di kode). Link reset password
  dari email lama ikut dialihkan karena GET.
- Sesi login tetap berlaku setelah pindah (cookie path `/`).
- Setelah login, arahkan ke `/internal/dashboard`.
- Halaman `/storage/...` tetap di akar.

### 5.8 Frontend publik

- **Entry Vite terpisah:**
  - `resources/js/site/main.jsx` dan `resources/css/site.css` untuk website
    publik;
  - `app.js`/`app.css` internal tetap.
  - Halaman internal tidak memuat React/Three.js, dan website publik tidak
    memuat bundel internal.
- **Teknologi:**
  - React 19;
  - three.js melalui @react-three/fiber dan @react-three/drei;
  - animasi scroll dengan GSAP ScrollTrigger atau Motion (pilihan
    builder);
  - Tailwind untuk gaya.
- **Pulau React** dipasang ke elemen Blade bertanda (mis.
  `<div data-island="hero" data-props='{...}'>`). Elemen itu sudah berisi
  versi HTML biasa (judul, gambar maskot) yang diganti React setelah dimuat.
- **Gaya visual:**
  - biru tua (≈ #0B2E6F), biru, cyan (≈ #0EC4E0), krem (≈ #F6E7BD), kuning
    aksen, dan ungu logo MyRobo;
  - font tebal membulat untuk judul (mirip poster Instagram) dan Poppins
    untuk teks.
  - Palet aktif dibatasi 2–3 warna inti + 1 aksen (R-29). Nilai final dan
    alasannya ditetapkan di `DESIGN.md`.

### 5.9 Kinerja dan aksesibilitas

- Bundel 3D dimuat belakangan, setelah konten utama tampil.
- Di HP atau perangkat lemah, dan jika `prefers-reduced-motion` aktif,
  tampilkan versi ringan: gambar maskot dengan animasi CSS sederhana, tanpa
  WebGL.
- Gambar responsif (`srcset`), lazy-load di bawah lipatan.
- Target Lighthouse mobile untuk beranda: Performance ≥ 70,
  Accessibility ≥ 90, SEO ≥ 90.
- Kontras teks memenuhi WCAG AA. Navigasi bisa dengan keyboard.

### 5.10 SEO

- Judul dan deskripsi per halaman dan per bahasa.
- Open Graph untuk pratinjau link WhatsApp dan Instagram.
- `sitemap.xml` berisi halaman ID dan EN.
- `robots.txt` mengecualikan `/internal`.
- Data terstruktur `EducationalOrganization` di beranda.

### 5.11 Arah desain dan filter anti-slop

Pengguna meminta plugin **antislop** dipakai **selama dikerjakan**. Inti
`antislop` berlaku untuk seluruh pekerjaan. Skill tambahannya:
- `antislop-ui` untuk tampilan;
- `antislop-copywriting` untuk teks;
- `antislop-human` untuk kontras, keyboard, dan state;
- `antislop-layoutmobile` untuk HP;
- `antislop-code` untuk komentar kode.

**Design Read:** company profile dan landing page sekolah robotik anak untuk
orang tua dan sekolah, dalam bahasa visual poster Instagram MyRobo (biru
tua, kuning, judul tebal membulat, maskot robot). Dial **ENERGY 3 /
RHYTHM 2 / MOTION 3**, dipilih pengguna. Di HP dan untuk
`prefers-reduced-motion`, gerakan turun ke tingkat 1–2 (lihat 5.9).

**Arah desain** ditulis ke `DESIGN.md` di akar proyek sebagai transkripsi
dari aset pengguna. Isinya hanya diambil dari aset itu, tidak dikarang:
- banner;
- mockup;
- poster Instagram;
- logo.

**Keputusan yang sudah disetujui pengguna:**
- **Maskot 3D dibentuk ulang dari logo dan banner** (kepala kapsul abu-abu,
  dua antena, mata oranye, badan abu-abu; revisi pemilik: tanpa mulut,
  bentuk membulat dan halus) dengan geometri
  three.js. Pratinjaunya disetujui pengguna dulu sebelum dipasang di
  produksi (R-23). Tidak memakai aset pihak lain.
- **Isi dan urutan bagian mengikuti mockup, tetapi tampilan tiap bagian
  dibedakan** (R-05, R-14):
  - Kenapa Pilih Kami: memakai foto kegiatan;
  - Kursus: jalur level yang naik;
  - Metode Pembelajaran: alur berurutan;
  - Belajar Apa Saja: komposisi tidak seragam;
  - tidak semua bagian berbentuk "judul tengah + grid kartu krem".
- Pola sirkuit/hexagon dan perpaduan biru-cyan boleh dipakai karena memang
  identitas banner resmi MyRobo (R-01, R-07). Alasan ini dicatat di
  `DESIGN.md`.

**Aturan konten (Hard Gate):**
- Angka (siswa, sekolah, juara) hanya tampil jika diisi tim dengan data
  asli (R-17). Tidak ada angka bawaan.
- Testimoni hanya dari orang tua sungguhan (R-18). Bagian disembunyikan jika
  kosong.
- FAQ berisi pertanyaan yang benar-benar ditanyakan orang tua atau sekolah
  (R-28). Bagian disembunyikan jika kosong.
- Konten contoh di seed lokal ditandai jelas sebagai contoh, misalnya
  `[DATA ASLI]`, dan tidak dibawa ke produksi (R-38).
- Tanpa em dash (—) di teks antarmuka. CTA spesifik, misalnya "Coba Kelas
  Gratis via WhatsApp", bukan "Get Started" atau "Pelajari Lebih Lanjut"
  (R-02, R-15, R-16).
- Logo sekolah mitra tidak diletakkan langsung di bawah hero (R-05).
- Ikon dipilih karena relevan dengan isinya, bukan set Lucide bawaan (R-04).
- Setiap tombol punya tujuan nyata. Menu hanya menunjuk halaman yang ada
  (R-24, R-26).

**Delivery Gate:** sebelum diserahkan, laporan PASS/FAIL antislop (4 blok)
dijalankan, disertai bukti klik-satu-per-satu di desktop dan HP (R-35). Ini
juga berlaku untuk panel Konten Website di internal: setiap daftar konten
punya state kosong, memuat, dan gagal (R-27).

## 6. Yang diserahkan ke builder

- Skema tabel konten (satu tabel per jenis atau tabel generik) dan cara
  menyimpan dua bahasa: kolom `_id`/`_en` atau JSON.
- Detail geometri dan animasi maskot 3D, dalam batas 5.11.
- Penyedia peta: embed Google Maps, atau Leaflet + OpenStreetMap tanpa kunci
  API. Disarankan yang tanpa kunci API.
- Library animasi scroll dan detail interaksi.
- Konten awal (seed lokal) untuk pratinjau: teks contoh berdasarkan
  Instagram. Konten asli diisi tim di produksi.
- Isi dashboard role marketing (cukup ringkasan jumlah konten dan link ke
  website).

## 7. Deploy (ringkas)

1. Push, lalu di server: `git pull`, `php artisan migrate --force`,
   `php artisan myrobo:siapkan-produksi` (atau perintah khusus untuk menambah
   izin role marketing), lalu `php artisan optimize`.
2. Unggah `build.zip` baru (berisi bundel internal dan publik) ke
   `public_html`.
3. Buat akun marketing dari menu Pengguna.
4. Ubah link bio Instagram ke officialmyrobo.com.
