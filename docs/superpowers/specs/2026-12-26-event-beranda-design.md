# Event di beranda website publik

Disetujui pemilik pada 2026-12-26 (pilihan C, daftar lewat WhatsApp).

## Tujuan
Pengunjung beranda tahu ada event MyRobo yang akan diadakan dan bisa langsung mendaftar lewat WhatsApp, tanpa halaman tertutup pop up.

## Pendekatan yang dipertimbangkan
- A. Pop up penuh: pasti terlihat, tetapi menutupi hero dan mengganggu pengunjung baru.
- B. Bagian event di bawah hero: tidak mengganggu, tetapi baru terlihat setelah scroll.
- C. B ditambah kartu kecil di pojok. **Dipilih**: langsung terlihat tanpa menutupi halaman.

## Perilaku
- Bagian event tepat di bawah hero: poster, nama, tanggal, lokasi, keterangan singkat, tombol daftar.
- Event terdekat tampil besar; event lain berupa daftar kecil di bawahnya.
- Tombol daftar membuka WhatsApp MyRobo dengan pesan yang menyebut nama event. Bila nomor WhatsApp belum diisi, tombol tidak tampil.
- Kartu kecil muncul beberapa detik setelah beranda dibuka, hanya untuk event terdekat. Klik: turun ke bagian event. Tutup: tidak muncul lagi untuk event itu di peramban yang sama.
- Event hilang otomatis sehari setelah tanggal terakhirnya (waktu Indonesia Barat). Tanpa event, bagian dan kartu tidak tampil.

## Panel Konten Website
Menu baru "Event": nama dan keterangan (ID wajib untuk nama, EN opsional), tanggal mulai (wajib), tanggal selesai (opsional, tidak boleh sebelum tanggal mulai), lokasi, poster, tampil.
Kompetisi tetap untuk dokumentasi lomba yang sudah selesai.

## Batasan
- Data beranda di-cache satu hari, jadi penyaringan tanggal dilakukan saat halaman dibuka, bukan saat data di-cache.
- Kartu tidak boleh menutupi tombol WhatsApp melayang di HP, bisa ditutup dengan keyboard, dan tidak merebut fokus.
- Mengikuti DESIGN.md: kuning hanya untuk tombol, tanpa tanda pisah panjang di teks situs.

## Bukan bagian pekerjaan ini
Pop up penuh, formulir pendaftaran di website, link pendaftaran selain WhatsApp, halaman detail per event.
