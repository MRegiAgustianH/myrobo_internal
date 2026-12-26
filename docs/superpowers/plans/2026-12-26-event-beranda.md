# Event di Beranda Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Beranda menampilkan event yang akan datang (bagian di bawah hero + kartu kecil), diisi dari panel, daftar lewat WhatsApp.

**Architecture:** Event menjadi satu jenis baru di `JenisKonten`, sehingga memakai halaman tabel dan form panel yang sudah ada. Data event ikut cache beranda; penyaringan tanggal dilakukan di controller setelah cache dibaca. Kartu dirender tersembunyi oleh Blade dan ditampilkan oleh satu modul JS kecil.

**Tech Stack:** Laravel 12, Blade, Alpine (panel), Tailwind 3 (`tailwind.site.config.js`), Vite, Pest.

**Spec:** `docs/superpowers/specs/2026-12-26-event-beranda-design.md`

## Global Constraints

- Warna dan bentuk mengikuti `DESIGN.md`; `kuning` hanya untuk tombol. Tanpa em dash atau en dash di teks situs.
- Semua teks antarmuka ada di `lang/id/situs.php` dan `lang/en/situs.php`; konten EN kosong memakai ID (`teks()`).
- Zona waktu `Asia/Jakarta` (sudah di `config/app.php`).
- Tanpa dependensi baru. Tidak ada link `/internal` di halaman publik.
- Commit hanya bila pemilik meminta; perubahan layout sebelumnya juga belum di-commit.

## Review Focus

1. Cache beranda lama di hosting belum punya kunci `event`: beranda tetap terbuka (Tugas 2).
2. Event lewat tanggal saat cache masih berlaku: hilang tanpa menyimpan ulang konten (Tugas 2).
3. Event tanpa poster, lokasi, atau keterangan: tampil rapi, tanpa gambar rusak (Tugas 2).
4. Mengubah event di panel: isian tanggal terisi tanggal lama, bukan kosong (Tugas 1).
5. `localStorage` diblokir peramban: kartu tetap bisa ditutup, tanpa error (Tugas 3).

---

### Task 1: Event di panel Konten Website

**Files:**
- Create: `database/migrations/2026_12_26_000000_create_situs_event_table.php`, `app/Models/Situs/Event.php`
- Modify: `app/Support/JenisKonten.php`, `resources/views/konten/_isian.blade.php`, `resources/views/konten/daftar.blade.php`
- Test: `tests/Feature/PanelKontenTest.php`

**Interfaces:**
- Produces: tabel `situs_event` (`nama_id/en`, `deskripsi_id/en` text, `tanggal_mulai` date, `tanggal_selesai` date null, `lokasi` null, `poster` null, `urutan`, `tampil`, timestamps).
- Produces: `Event extends KontenDaftar`; cast kedua tanggal `date`; `akanDatang(): bool` (tanggal terakhir >= hari ini); `tanggalTeks(): string`.
- Produces: tipe kolom `tanggal` dengan opsi `sejak` (nama kolom pembanding), dan opsi jenis `urut_otomatis`.

- [ ] **Step 1: Tulis tes yang gagal**
  - `marketing menambah event`: post jenis `event` dengan `nama_id`, `tanggal_mulai` 2027-01-12, `poster` gambar palsu; tanpa error, `Event::sole()->tanggal_mulai->toDateString()` = `2027-01-12`, poster ada di disk.
  - `event wajib nama dan tanggal mulai`: post kosong; error `nama_id` dan `tanggal_mulai`.
  - `tanggal selesai tidak boleh sebelum tanggal mulai`: 2027-01-12 dan 2027-01-10; error `tanggal_selesai`.
  - `form ubah event membawa tanggal lama`: halaman daftar memuat `2027-01-12` tanpa `2027-01-12T` atau `2027-01-11T`.
  - `daftar event tanpa tombol urutan dan menandai yang lewat`: tidak ada `Pindah naik`; event kemarin menampilkan `Sudah lewat`.
  - `tanggalTeks`: satu hari `12 Januari 2027`; rentang `12 Januari 2027 sampai 14 Januari 2027` (EN memakai `to`).
- [ ] **Step 2:** `php artisan test --filter=PanelKontenTest`. Harapan: tes baru gagal.
- [ ] **Step 3: Migrasi dan model.** `down()` menghapus tabel.
- [ ] **Step 4: `JenisKonten`.** Jenis `event` di urutan pertama: judul `Event`, satuan `event`, `urut_otomatis` true, bantuan "Event yang akan diadakan. Yang terdekat tampil paling besar di beranda, dan hilang otomatis setelah tanggalnya lewat." Kolom: `nama` (dwibahasa, wajib), `tanggal_mulai` (wajib), `tanggal_selesai` (`sejak` => `tanggal_mulai`, bantuan "Kosongkan bila hanya satu hari."), `lokasi`, `deskripsi` (dwibahasa_panjang), `poster` (gambar, lebar 1200). Aturan `tanggal`: `date_format:Y-m-d`, ditambah `after_or_equal:<sejak>` bila ada.
- [ ] **Step 5: Tampilan panel.** `_isian`: input `type="date"`. `daftar`: tanggal diformat `Y-m-d` di `$dataBaris`; bila `urut_otomatis`, kolom Urutan tidak dirender; untuk event tampilkan `tanggalTeks()` dan label `Sudah lewat`.
- [ ] **Step 6:** Jalankan lagi. Harapan: semua lulus.

### Task 2: Bagian event di beranda

**Files:**
- Create: `resources/views/situs/beranda/event.blade.php`
- Modify: `app/Support/KontenSitus.php`, `app/Http/Controllers/Situs/SitusController.php`, `resources/views/situs/beranda.blade.php`, `lang/{id,en}/situs.php`
- Test: `tests/Feature/SitusPublikTest.php`

**Interfaces:**
- Consumes: `Event::akanDatang()`, `Event::tanggalTeks()`.
- Produces: `KontenSitus::waUrl(?string $locale = null, ?string $pesan = null)`; `$pesan` menggantikan pesan bawaan.
- Produces: `$event` (Collection terurut `tanggal_mulai` lalu `id`) di view beranda; bagian ber-`id="event"`.
- Produces: kunci bahasa `situs.event`: `judul` (Event terdekat / Upcoming event), `lain` (Event berikutnya / More events), `daftar` (Daftar lewat WhatsApp / Register on WhatsApp), `pesan` (`Halo MyRobo, saya ingin mendaftar event :nama.` / `Hi MyRobo, I would like to register for :nama.`), `lihat` (Lihat event / See event), `tutup` (Tutup info event / Dismiss event notice), `sampai` (sampai / to).

- [ ] **Step 1: Tulis tes yang gagal**
  - `event terdekat tampil lebih dulu`: dua event besok dan bulan depan, dibuat terbalik; `assertSeeInOrder` nama terdekat lalu berikutnya.
  - `event hari ini tampil, yang kemarin tidak`; event tiga hari yang berakhir hari ini masih tampil.
  - `event hilang setelah lewat walau cache masih ada`: buka `/`, `travel(2)->days()`, buka lagi; nama tidak ada.
  - `cache lama tanpa event tidak merusak beranda`: buka `/`, hapus kunci `event` dari `situs.beranda.id`, simpan lagi; `/` tetap 200.
  - `tombol daftar menyebut nama event`: ada `urlencode('Halo MyRobo, saya ingin mendaftar event Lomba Robot.')`; `/en` memakai pesan EN.
  - `tanpa nomor WA event tetap tampil tanpa tombol daftar`.
  - `event tanpa poster, lokasi, dan keterangan tampil` tanpa `<img` di dalam bagian event.
  - `tanpa event, bagian dan kartu tidak dirender`: tidak ada `id="event"` maupun `data-kartu-event`.
- [ ] **Step 2:** `php artisan test --filter=SitusPublikTest`. Harapan: tes baru gagal.
- [ ] **Step 3: `waUrl` dan controller.** Cache menyimpan semua event `tampil`; setelah cache dibaca, saring dengan `akanDatang()` memakai `$data['event'] ?? collect()`.
- [ ] **Step 4: Tampilan.** Tepat setelah hero, latar `bg-krem`. Poster tampil utuh (tidak dipotong), dua kolom mulai `lg`, satu kolom di HP. Tanpa poster: satu kolom teks. Event lain berupa daftar kecil berisi nama, tanggal, lokasi, dan tautan daftar.
- [ ] **Step 5:** Jalankan lagi. Harapan: semua lulus.

### Task 3: Kartu kecil di pojok

**Files:**
- Create: `resources/views/situs/partials/kartu-event.blade.php`, `resources/js/site/kartu-event.js`
- Modify: `resources/views/situs/beranda.blade.php`, `resources/js/site/main.jsx`, `DESIGN.md`
- Test: `tests/Feature/SitusPublikTest.php`, lalu pemeriksaan di peramban

**Interfaces:**
- Consumes: `$event->first()`, kunci bahasa `situs.event.*`, `id="event"`.
- Produces: `pasangKartuEvent(): void`; elemen `<aside data-kartu-event="{id}" hidden>` berisi tautan `#event` dan tombol `data-tutup`; kunci `localStorage` `myrobo-event-ditutup` berisi id event.

- [ ] **Step 1: Tes yang gagal** `kartu hanya untuk event terdekat`: beranda memuat tepat satu `data-kartu-event`, dengan id event terdekat dan atribut `hidden`; `/kursus` tidak memuatnya.
- [ ] **Step 2: Blade dan JS.** Muncul 4 detik setelah halaman dibuka, tanpa memindahkan fokus. Tidak muncul bila id sama dengan yang tersimpan. Sembunyi saat bagian event terlihat dan setelah tautannya diklik. Semua akses `localStorage` dalam `try/catch`. Posisi: kiri bawah di desktop; di HP tepat di atas tombol WhatsApp melayang.
- [ ] **Step 3:** `php artisan test --filter=SitusPublikTest`. Harapan: lulus.
- [ ] **Step 4:** Build: `GOMAXPROCS=2 GOGC=30 npx vite build`. Harapan: selesai tanpa error.
- [ ] **Step 5: Periksa di peramban** pada 320, 375, 768, 1024, 1440, dan 2100px: tidak ada geser samping; kartu tidak menutupi tombol WhatsApp; Tab lalu Enter menutup kartu; setelah ditutup dan dimuat ulang tidak muncul; event lain memunculkannya lagi; `localStorage` diblokir tidak menimbulkan error; reduced-motion tanpa animasi. Lihat tangkapan layar desktop dan HP, dengan dan tanpa poster.
- [ ] **Step 6: Catat kartu event di `DESIGN.md`, lalu jalankan seluruh tes** (`php artisan test`). Harapan: semua lulus.
- [ ] **Step 7: Kemas `C:\Users\ayura\Downloads\build.zip`** dari isi `public/build` (path garis miring biasa). Deploy: `git pull`, `php artisan migrate --force`, `php artisan optimize`, unggah isi zip.
