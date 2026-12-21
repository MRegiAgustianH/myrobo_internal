# Filter periode (bulan/tahun) di dashboard

**Tujuan:** pengguna bisa melihat card dan chart dashboard untuk periode lain (bulan lalu, tahun lalu, satu tahun penuh),
misalnya untuk rapat atau tutup buku bulanan. Sekarang semua angka periodik terkunci ke bulan berjalan.

## Keputusan (disetujui 20 Des 2026)

- Dua dropdown di kanan atas dashboard: **Bulan** (`Semua bulan`, Januari–Desember) dan **Tahun** (tahun data tertua s.d. tahun ini).
  Berganti pilihan langsung memuat ulang; periode di query string `?bulan=11&tahun=2026` (`bulan=semua` untuk setahun).
  Tombol **Bulan ini** kembali ke periode sekarang. Bulan/tahun di masa depan tidak bisa dipilih (input di luar batas → dinormalkan ke bulan ini).
- **Per bulan:** card kas (masuk/keluar/saldo), card pembayaran lunas/belum, meter pembayaran, kas per cabang → bulan terpilih.
  Chart arus kas & kehadiran → 6 bulan yang berakhir di bulan terpilih.
- **Semua bulan:** card → total tahun itu; meter pembayaran & kas per cabang → setahun; chart → Januari–Desember tahun itu
  (dibatasi s.d. bulan ini untuk tahun berjalan).
- Judul card/chart menyebut periodenya ("Uang masuk · November 2026" / "· 2026").
- Data master (jumlah sekolah, peserta, instruktur, jadwal, cabang), status rapor, dan dashboard instruktur/inventaris **tidak** ikut filter.
- Pembatasan cabang/sekolah per role tetap berlaku.

## Pendekatan

1. **Objek periode kecil (`App\Support\Periode`) + query string** — dipilih: satu tempat untuk membaca/validasi input,
   menghasilkan rentang tanggal & daftar bulan untuk chart; `DataGrafik` dan `ringkasanKas` menerima periode.
   Halaman tetap server-rendered seperti sekarang.
2. Filter AJAX yang memperbarui chart tanpa reload — ditolak: perlu endpoint JSON per role dan JS tambahan; reload cukup cepat.
3. Filter per-chart terpisah — ditolak: membingungkan, angka antar card tidak lagi satu periode.

## Diserahkan ke pelaksana

Tata letak persis dropdown di tiap view dashboard (satu komponen Blade dipakai bersama).
