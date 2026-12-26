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

- **Judul:** **Fredoka** (600-700), self-host lewat `@fontsource-variable/fredoka`. Alasan: ujung hurufnya membulat, sejalan dengan logotype "myrobo" yang membulat dan judul tebal di poster Instagram. Terasa ramah anak tanpa jadi kekanak-kanakan.
- **Teks:** **Poppins** (400/500/600), self-host lewat `@fontsource/poppins`. Alasan: font yang dipakai pengguna di mockup. Bentuknya geometris dan mudah dibaca di HP.
- Tanpa monospace dan tanpa label huruf besar berjarak lebar (R-06).
- **Skala (mobile → desktop):**
  - H1 40 → 72px;
  - H2 30 → 48px;
  - H3 20 → 24px;
  - teks 16 → 18px;
  - kecil 14px.

## Motif identitas

1. **Stiker:** label dan tombol utama berwarna kuning dengan garis tepi `malam` 2px dan bayangan keras tanpa blur (offset 0 4px, `malam`). Diambil dari kotak kuning bergaris di poster Instagram (mis. "Berhitung atau Berkreasi?"). Ini satu-satunya bayangan besar di halaman. Alasannya identitas, bukan elevasi (R-12).
2. **Garis sirkuit:** garis tipis cyan dengan titik bulat di ujung, diambil dari pola sirkuit/hexagon di banner resmi.
   - Dipakai sebagai **penghubung**: jalur antar level kursus, alur metode pembelajaran, dan pemisah bagian.
   - Tidak dipakai sebagai latar penuh halaman (R-07: identitas banner, dipakai terbatas).
3. **Maskot:** robot abu-abu berkepala dengan puncak kubah halus dan bagian bawah bersegi seperti dagu, panel trapesium di dahi, dua antena, mata oranye, tanpa mulut (permintaan pemilik), badan bersegi seperti banner. 3D bergaya kartun: bayangan bertingkat dan garis tepi hitam seperti logo. Tampil 3D di hero dan sebagai pemandu kecil di beberapa bagian (gambar statis).

## Bentuk

- **Radius:**
  - kartu dan panel 16px;
  - tombol dan stiker 12px;
  - gambar 12px;
  - tidak ada yang berbentuk pil kecuali penanda status kecil (R-11).
- **Bayangan:** hanya bayangan stiker (lihat motif). Satu pengecualian: bayangan tipis di navbar mengambang, supaya kotak putihnya terpisah dari bagian putih di bawahnya.
- **Glow dan glassmorphism:** tidak dipakai.
- **Ikon:** set kecil yang digambar khusus (SVG garis 2px, sudut membulat) untuk WhatsApp, Instagram, TikTok, YouTube, Facebook, peta, jam, dan panah navigasi galeri. Ikon fitur tidak dipakai. Kartu memakai foto kegiatan atau maskot, bukan ikon generik (R-04).

## Komposisi beranda (RHYTHM 2: konsisten, dengan jeda yang disengaja)

| # | Bagian | Komposisi | Alasan |
|---|---|---|---|
| 0 | Navbar | Kotak putih radius 16px yang mengambang di atas latar, tetap terlihat saat digulir. | Referensi layout pemilik (25 Des 2026). |
| 1 | Hero | Judul Fredoka krem besar rata tengah (sampai 88px), sub dan dua tombol di bawahnya. Lalu ruang kelas robotik bergaris selebar layar dengan maskot 3D di tengah sebagai satu-satunya yang berwarna penuh. Gradasi vertikal: teks selalu di atas `malam`, `langit` hanya di area adegan. | Referensi layout pemilik. Ruang kelas menunjukkan kegiatan nyata: merakit, memprogram, piala lomba. |
| 2 | Event | Tepat di bawah hero, hanya bila ada event mendatang. Poster utuh di kiri, nama, tanggal, lokasi, dan tombol daftar WhatsApp di kanan; event lain berupa daftar. Latar krem. Kartu kecil di pojok kiri bawah menunjuk ke bagian ini dan bisa ditutup. | Pemilik memilih ini daripada pop up yang menutupi halaman (26 Des 2026). |
| 3 | Kenapa Pilih Kami | Kolom rata tengah tanpa bingkai kartu: foto dalam lingkaran krem (nomor bila belum ada foto), judul, teks pendek. 3 kolom di desktop, 4 kolom bila isinya tepat 4. | Referensi layout pemilik. Semua keunggulan setara, jadi ukurannya sama (R-14). |
| 4 | Kursus | **Jalur naik**: level-level sebagai anak tangga yang naik dari kiri ke kanan, dihubungkan garis sirkuit. Memilih level membuka panel krem berisi gambar, usia, deskripsi, poin materi. | Level kursus memang berjenjang. Tab di mockup-3 dipertahankan sebagai cara memilih. |
| 5 | Belajar Apa Saja | Deretan gambar besar dengan judul di bawah, posisi naik-turun bergantian (desktop). Di HP digeser horizontal. | Variasi dari bagian 3. Isinya visual. |
| 6 | Metode Pembelajaran | Alur berurutan yang digambar garis sirkuit dan menyala saat discroll. Jumlah langkah mengikuti isi panel (tidak dipaksa 3). | Metode adalah proses berurutan (R-05). |
| 7 | Prestasi | Pita `malam`: satu kompetisi utama dengan foto sampul besar, daftar juara dengan label stiker kuning. Kompetisi lain berupa kartu kecil. Tautan ke `/kompetisi`. | Gaya poster "Selamat & Sukses" di Instagram. |
| 8 | Sekolah mitra | Pita putih, logo selalu berjalan pelan ke kiri, diulang bila mitranya sedikit (berhenti saat disorot atau `prefers-reduced-motion`). Tidak tepat di bawah hero. | Bukti nyata kerja sama sekolah. |
| 9 | Lokasi | Dua kolom: peta (Leaflet/OSM) dan daftar lokasi. | Orang tua mencari lokasi terdekat. |
| 10 | Testimoni | Satu atau dua kutipan besar, tanpa avatar karangan. Hanya bila ada. | R-18. |
| 11 | Coba Kelas Gratis | Pita `malam`: judul krem dan tombol stiker kiri, maskot dalam lingkaran `langit` kanan yang terpotong tepi bawah. | Referensi layout pemilik. |
| 12 | FAQ | Akordeon krem di atas `malam` (`<details>`). Hanya bila ada. | Mockup-5. |
| 13 | Footer | Latar `malam`: logo, alamat, kode QR WhatsApp (tombol di HP), media sosial, lokasi. Ditutup tulisan `myrobo` dari logo resmi (vektor, bukan font) selebar wadah, hanya separuh atasnya yang tampil di tepi bawah halaman, gradasi putih ke `kabut`. | Referensi layout pemilik. Putih senada dengan alas logo dan QR di atasnya; kuning tetap khusus untuk tombol. |

**Halaman detail** (`/kursus`, `/kompetisi`, `/kompetisi/{slug}`, `/program-sekolah`, `/tentang-kami`) memakai komponen yang sama:
- kepala halaman pendek berlatar banner resmi yang agak diburamkan, dilapisi `malam` (lebih pekat di sisi teks), dengan garis sirkuit (permintaan pemilik, 26 Des 2026);
- isi di atas putih/krem.

## Gerak (MOTION 3, dengan batas)

| Gerak | Tujuan | Di HP / reduced-motion |
|---|---|---|
| Maskot 3D mengikuti kursor, antena bergoyang | Sambutan, titik fokus tunggal hero | Gambar statis. Reduced-motion: tanpa animasi. |
| Maskot berputar dan mengecil saat hero discroll | Transisi ke isi | Tidak ada |
| Jalur kursus dan alur metode "tergambar" saat discroll (dipin di desktop) | Menunjukkan urutan | Tergambar penuh tanpa pin |
| Kerangka berkilau (skeleton) saat pindah halaman lebih dari 150 md dan saat foto dimuat | Menunjukkan halaman sedang dibuka | Reduced-motion: kerangka diam |
| Kartu event naik pelan 4 detik setelah beranda dibuka | Memberi tahu ada event tanpa menutupi halaman | Langsung tampil bila reduced-motion |
| Logo mitra berjalan | Menunjukkan jumlah mitra tanpa memakan tempat | Diam, bisa digeser |

- Tidak ada fade-up massal di setiap elemen, dan tidak ada animasi loop tanpa pemicu selain antena maskot yang halus (R-19).
- Hover: tombol stiker turun 2px (bayangan mengecil), seperti ditekan.

## Tema

Hanya tema terang dengan bagian-bagian biru tua. Website mengikuti identitas poster MyRobo (biru tua + krem), jadi tidak ada tombol mode gelap (R-21: alasan merek).
