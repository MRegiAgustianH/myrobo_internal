# DESIGN.md · Website publik MyRobo School of Robotics

Arah desain untuk website publik `officialmyrobo.com`, **bukan** untuk sistem internal di `/internal`.
Isinya disalin dari materi milik MyRobo sendiri, tanpa gaya karangan:
- banner resmi (`docs/superpowers/specs/assets/2026-12-22-company-profile/banner-hero.png`);
- wireframe pengguna (`mockup-1` s.d. `mockup-6`);
- poster Instagram @myrobo_official (`referensi-instagram-1..4`);
- logo (`public/images/applogo.png`).

Semua warna diukur langsung dari file-file itu.

## Identitas

- **Siapa:** sekolah robotik untuk anak (ekstrakurikuler sekolah, home private, kompetisi).
- **Untuk siapa:** orang tua (kebanyakan membuka dari HP lewat Instagram/WhatsApp) dan pihak sekolah.
- **Kepribadian:** ceria, berani, dan "bisa dipegang". Seperti poster Instagram MyRobo: judul tebal membulat, label kuning seperti stiker, maskot robot yang ramah, dan foto anak-anak yang sedang merakit.
- **Bukan:** gaya startup teknologi yang dingin, mode gelap neon, atau ilustrasi generik.

**Design Read:** company profile dan landing page sekolah robotik anak untuk orang tua dan sekolah, dalam bahasa visual poster Instagram MyRobo. Dial **ENERGY 3 / RHYTHM 2 / MOTION 3**.

## Palet (2 inti + 1 aksen, R-29)

| Token | Hex | Sumber | Peran | Alasan satu baris |
|---|---|---|---|---|
| `malam` | `#0B2D72` | latar mockup, latar banner `#00357A` | latar dominan, teks di atas krem | Biru tua adalah warna terbesar di banner dan semua poster. |
| `krem` | `#F6E7BC` | kartu mockup | permukaan kartu, panel, footer | Pengguna memilihnya sendiri di mockup. Hangat, kontras dengan biru. |
| `kuning` | `#F9CA39` | judul poster IG (rata-rata 4 poster) | **aksen tunggal**: tombol WhatsApp, label stiker | Kuning dipakai poster untuk kata yang paling penting, jadi di web ia hanya menandai aksi utama. |

**Pendukung** (turunan dari palet inti, bukan warna baru):
- `langit` `#186FB1`: biru terang dari gradasi banner, hanya di latar hero, tidak untuk teks kecil.
- `sirkuit` `#0AC4E0`: cyan dari mockup, **hanya** untuk garis motif sirkuit. Dilarang sebagai latar teks putih (kontras 2.1).
- Putih `#FFFFFF` dan tinta `#1E2A44` adalah netral.

**Warna artwork** (bukan warna UI, hanya muncul di logo dan maskot):
- ungu logo `#27089E`;
- oranye mata maskot `#FB873E`;
- abu maskot `#9EA4AA` (kepala), badan bergradasi `#9C9FA4` ke `#6C8193` (makin kebiruan ke bawah, seperti banner).

**Gradasi:** hanya dua: nama merek raksasa di footer (putih ke `kabut`) dan satu, di latar hero: `malam` ke `langit`, sama seperti banner resmi (R-01: identitas merek).

## Kontras (WCAG, diukur)

| Teks / latar | Rasio | Dipakai untuk |
|---|---|---|
| putih / malam | 12.86 | teks utama di bagian biru |
| krem / malam | 10.46 | judul dan teks di bagian biru |
| malam / krem | 10.46 | teks di kartu krem |
| tinta `#1E2A44` / krem | 11.62 | paragraf panjang di kartu krem |
| `#4A5670` / krem | 5.98 | teks sekunder di kartu krem |
| `#C9D6EE` / malam | 8.78 | teks sekunder di bagian biru |
| malam / kuning | 8.29 | teks tombol WhatsApp |
| sirkuit / malam | 6.12 | label kecil cyan di biru |
| putih / langit | 5.32 | teks di area hero yang terang |
| putih / sirkuit | **2.10** | **dilarang** |

## Tipografi

Mengikuti template BAYU (disetujui pemilik, 26 Des 2026). Semua font di-host sendiri lewat `@fontsource`.

- **Judul dan teks:** Plus Jakarta Sans (400 sampai 800), judul rapat (letter-spacing -0.035em).
- **Nomor besar dan judul penutup:** Barlow Condensed 800.
- **Satu kata miring per judul:** Instrument Serif italic, ditulis `*kata*` di berkas bahasa.
- **Label kecil** (topik, langkah, usia): JetBrains Mono, minimal 12,5px, tanpa huruf besar berjarak lebar.
- Tulisan `myrobo` selalu gambar vektor dari logo resmi, bukan font.

## Motif identitas

1. **Kartu cetak:** garis tepi `malam` 1,8px dengan bayangan keras tanpa blur (8px 8px) berwarna `krem`, `kabut`, atau `langit`. Kuning tetap khusus tombol utama.
2. **Garis sirkuit:** garis tipis cyan dengan titik bulat di ujung, diambil dari pola sirkuit/hexagon di banner resmi.
   - Dipakai sebagai **penghubung**: jalur antar level kursus, alur metode pembelajaran, dan pemisah bagian.
   - Tidak dipakai sebagai latar penuh halaman (R-07: identitas banner, dipakai terbatas).
3. **Maskot:** robot abu-abu berkepala dengan puncak kubah halus dan bagian bawah bersegi seperti dagu, panel trapesium di dahi, dua antena, mata oranye, tanpa mulut (permintaan pemilik), badan bersegi seperti banner. 3D bergaya kartun: bayangan bertingkat dan garis tepi hitam seperti logo. Tampil 3D di hero dan sebagai pemandu kecil di beberapa bagian (gambar statis).

## Bentuk

- **Radius:** kartu 16 sampai 22px, gambar 10 sampai 14px, tombol utama berbentuk pil dengan lingkaran ikon.
- **Bayangan:** hanya bayangan keras kartu cetak.
- **Glow dan glassmorphism:** tidak dipakai.
- **Ikon:** set kecil yang digambar khusus (SVG garis 2px, sudut membulat) untuk WhatsApp, Instagram, TikTok, YouTube, Facebook, peta, jam, dan panah navigasi galeri. Ikon fitur tidak dipakai. Kartu memakai foto kegiatan atau maskot, bukan ikon generik (R-04).

## Komposisi beranda

Susunan mengikuti template BAYU; pemetaannya di `docs/superpowers/specs/2026-12-26-layout-bayu-design.md`.
Urutan: hero, event, pita mitra, pernyataan, metode, keunggulan, kursus, belajar, prestasi, lokasi, testimoni, FAQ, coba kelas gratis, footer.

- Nomor besar (01 sampai 05) dihitung dari bagian yang tampil, jadi tidak pernah meloncat.
- Item tanpa foto memakai `partials/ganti-foto` (maskot dan nomor). Foto dari panel otomatis menggantikannya. Tidak ada foto stok.
- Halaman menu diawali kartu berisi banner resmi yang diburamkan dan dilapisi `malam`.
- Kompetisi memakai linimasa per tahun; Tentang Kami memuat banner yang terbelah tiga lalu menyatu.

## Gerak

| Gerak | Berkas | HP / reduced-motion |
|---|---|---|
| Banner hero membesar, memburam, lalu judul dan maskot 3D masuk | `koreografi.js` | HP: maskot gambar. Reduced-motion: judul langsung tampil |
| Foto metode berganti mengikuti langkah | `koreografi.js` | HP: foto di tiap kartu |
| Maskot disorot per keunggulan | `koreografi.js` | Reduced-motion: semua kartu berjajar |
| Rak kursus bergeser mengikuti gulir | `koreografi.js` | HP, layar pendek, dan reduced-motion: digeser sendiri |
| Kartu prestasi bertumpuk, garis tergambar, huruf berjatuhan | `koreografi.js` | Reduced-motion: diam |
| Navbar menyingkir saat digulir turun | `menu.js` | Sama |
| Kerangka saat pindah halaman, kartu event, pita mitra | `kerangka.js`, `kartu-event.js`, CSS | Tidak berubah |

- Kelas `.motion` di `<html>` menyalakan semua gerak. Tanpa kelas itu tidak ada bagian yang dipin dan semua isi terbaca.
- Isi yang belum masuk layar tidak boleh memakai `visibility: hidden` atau `display: none`, supaya tetap terbaca pembaca layar dan bisa dicapai keyboard.

## Tema

Hanya tema terang dengan bagian-bagian biru tua. Website mengikuti identitas poster MyRobo (biru tua + krem), jadi tidak ada tombol mode gelap (R-21: alasan merek).
