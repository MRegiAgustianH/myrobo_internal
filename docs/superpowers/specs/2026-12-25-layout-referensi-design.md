# Penataan ulang layout beranda mengikuti referensi (rancangan singkat)

Tanggal: 2026-12-25. Melengkapi `2026-12-22-company-profile-design.md`.

## Maksud
Pemilik memberi tiga tangkapan layar situs "Finora" **hanya sebagai referensi tata letak**.
Font (Fredoka + Poppins), warna (malam, krem, kuning), maskot, isi, panel admin, dua bahasa,
dan urutan bagian tetap. Yang berubah hanya cara lima bagian ditata.

## Tujuan
- Hero terasa lebih lapang dan berani: judul besar di tengah, adegan lebar di bawahnya.
- Bagian keunggulan, ajakan trial, dan footer mengikuti pola tata letak referensi.

## Bukan tujuan
- Bukan meniru tampilan Finora (warna ungu, font ramping kapital, ilustrasi orang). R-30.
- Tidak menambah isi baru, tidak mengubah panel atau database.
- Bagian lain (kursus, belajar, metode, prestasi, mitra, lokasi, testimoni, FAQ) dan halaman detail tidak disentuh.

## Pendekatan yang dipertimbangkan (adegan hero)
1. **Maskot 3D di ruang kelas bergaris (dipilih pemilik).** Ruang kelas robotik digambar sebagai SVG garis tipis
   (meja, kit robot, laptop, rak, piala), maskot 3D berdiri di tengah sebagai satu-satunya yang berwarna penuh.
2. Deretan foto kegiatan dari galeri kompetisi. Ditolak: hero kosong bila foto belum diunggah, maskot tidak terpakai.

## Rancangan per bagian
| Bagian | Layout baru |
|---|---|
| Navbar | Kotak putih membulat yang mengambang di atas latar (tidak menempel tepi), bayangan tipis, tetap sticky. Isi menu, tombol bahasa, tombol WhatsApp, dan menu HP tetap. |
| Hero beranda | Judul Fredoka krem rata tengah, jauh lebih besar (sampai sekitar 6rem di layar lebar). Sub dan dua tombol rata tengah di bawahnya. Lalu adegan selebar wadah: lantai dan perabot kelas bergaris `kabut`/`langit` di atas gradasi malam, maskot 3D di tengah depan. Motif sirkuit tetap di sudut. HP: judul, tombol, lalu adegan yang dipotong ke tengah dengan gambar maskot cadangan. |
| Kenapa Pilih Kami | Kolom rata (3 per baris di desktop, 2 di tablet, 1 di HP), tanpa bingkai kartu. Tiap kolom: foto keunggulan dalam lingkaran berlatar krem; bila tidak ada foto, nomor urut besar dalam lingkaran krem. Judul tebal malam, teks pendek di bawahnya, rata tengah. Menggantikan susunan "satu besar + daftar" yang sekarang. |
| Coba Kelas Trial Gratis | Pita penuh berwarna malam: judul krem, teks, dan tombol stiker WhatsApp di kiri; maskot besar (gambar statis) di kanan dalam lingkaran langit. HP: bertumpuk, maskot di bawah. |
| Footer | Tetap latar malam. Kiri: logo, alamat, kalimat ajakan, dan **kode QR** yang membuka WhatsApp admin (khusus layar md ke atas; di HP diganti tombol). Tengah: media sosial dan email. Kanan: lokasi. Paling bawah: kata **MYROBO** raksasa selebar wadah, gradasi krem ke kuning, terpotong sedikit di tepi bawah. Baris hak cipta dan tautan login internal tetap. |

## Batasan
- Tetap lolos aturan sebelumnya: kontras AA, tap target 44px, keyboard, tanpa em dash, tanpa data palsu, reduced-motion.
- QR dibuat di browser dari nomor WhatsApp di Pengaturan (paket kecil `qrcode-generator` di build Vite; hosting tidak punya Node). Bila nomor kosong, QR tidak tampil.
- Ilustrasi ruang kelas digambar sendiri sebagai SVG garis, ringan, dekoratif (`aria-hidden`).
- Tidak boleh ada geser ke samping di 320 sampai 1440px.

## Diserahkan ke pembuat
Detail gambar perabot kelas, ukuran tepat judul per breakpoint, dan jarak antarbagian, selama mengikuti tabel di atas dan DESIGN.md.
