# Filter Periode Dashboard Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Dropdown bulan/tahun (termasuk "Semua bulan") yang menggerakkan card dan chart periodik di dashboard.

**Architecture:** Value object `App\Support\Periode` membaca & menormalkan `?bulan=&tahun=`; `DashboardController` meneruskannya ke `ringkasanKas` dan `DataGrafik`; komponen Blade `x-filter-periode` dipakai di lima dashboard.

**Tech Stack:** Laravel 12, Blade, Tailwind, Pest (MySQL `myrobo_test`).

**Spec:** `docs/superpowers/specs/2026-12-20-filter-periode-dashboard-design.md`

## Global Constraints

- Query string: `bulan` = `1`–`12` atau `semua`; `tahun` = 4 digit. Masa depan / tidak valid → bulan ini.
- Label: per bulan `"November 2026"` (nama bulan bahasa Indonesia), setahun `"2026"`.
- Data master, status rapor, dashboard instruktur & inventaris tidak berubah.
- Batas cabang/sekolah per role tetap.

## Review Focus

1. `?bulan=13`, `?tahun=abc`, `?tahun=2099` → dinormalkan ke bulan ini, tidak 500. (Task 1 test `normalisasi input`)
2. Tahun berjalan + "Semua bulan" → chart Jan s.d. bulan ini, bukan bulan masa depan berisi nol. (Task 1 test `bulanGrafik`)
3. Periode lampau: arus kas tidak ikut menghitung transaksi setelah periode (batas atas). (Task 2 test)
4. Admin cabang memilih periode → tetap hanya data cabangnya. (Task 3 test)
5. Pembayaran non-bulanan (bulan null) tidak ikut card per bulan, ikut di "Semua bulan". (Task 3 test)

---

### Task 1: `Periode`

**Files:** Create `app/Support/Periode.php`; Test `tests/Unit/PeriodeTest.php` (pakai `Carbon::setTestNow('2026-12-20')`).

**Interfaces — Produces:**
- `Periode::dariRequest(Request $r): self`, `Periode::bulanIni(): self`
- props `int $tahun`, `?int $bulan` (null = semua bulan); `setahun(): bool`, `sekarang(): bool`
- `awal(): CarbonImmutable`, `akhir(): CarbonImmutable` (akhir bulan / akhir tahun)
- `label(): string`, `judulTren(): string` (`"6 bulan s.d. November 2026"` / `"Januari–Desember 2026"`, tahun berjalan `"Januari–Desember 2026"` tetap teks sama)
- `bulanGrafik(): array<CarbonImmutable>` (per bulan: 6 awal-bulan berakhir di bulan terpilih; setahun: Jan..Des, dipotong s.d. bulan ini untuk tahun berjalan)
- `query(): array` (`['bulan' => 11|'semua', 'tahun' => 2026]`)
- `static pilihanTahun(): int[]` (tahun tertua dari `keuangans.tanggal`/`jadwals.tanggal_mulai`/`pembayarans.tahun` s.d. tahun ini, menurun; minimal tahun ini)

- [ ] Tes: default = Desember 2026; `semua` → setahun; `bulan=13`/`tahun=abc`/`tahun=2099`/`bulan=12&tahun=2027` → bulan ini; label; bulanGrafik (6 bulan berakhir Nov 2026; setahun 2025 → 12; setahun 2026 → 12 karena Desember = bulan ini; setahun dengan now Mar → 3).
- [ ] Implementasi, tes hijau.

### Task 2: `DataGrafik` menerima periode

**Files:** Modify `app/Support/DataGrafik.php`; Test `tests/Feature/DashboardTest.php`.

- `arusKas(?int $cabangId = null, ?int $sekolahId = null, ?Periode $periode = null)`; `kehadiran(...)` sama; rentang = `bulanGrafik()`, filter tanggal `>= awal bulan pertama` **dan** `<= akhir()`.
- `pembayaranBulanIni` → `pembayaran(?int $cabangId, ?int $sekolahId, ?Periode $periode = null)`; setahun = `where tahun` saja.
- `kasMasukPerCabang(?Periode $periode = null)`; rentang `awal()`–`akhir()`.
- Default `null` = `Periode::bulanIni()`.
- [ ] Tes: transaksi Des 2026 tidak muncul di arusKas periode Nov 2026; setahun 2026 menjumlah semua bulan.

### Task 3: Controller + view + komponen

**Files:** Modify `DashboardController.php`, 5 view dashboard, `components/meter-pembayaran.blade.php`; Create `components/filter-periode.blade.php`; Test `tests/Feature/DashboardTest.php`.

- `index(Request $request)` → `Periode::dariRequest`; view menerima `periode` (`Periode`) dan `pilihanTahun`; variabel `bulan`/`tahun` dihapus dari view.
- `ringkasanKas` → `whereBetween('tanggal', [awal, akhir])`.
- Card pembayaran lunas/belum (admin, cabang, bendahara) & total pembayaran + total absensi (sekolah) → periode.
- Meter: judul `"Pembayaran {label}"`.
- Judul chart tren: `"Arus kas · {judulTren}"`, `"Tingkat kehadiran peserta · {judulTren}"`; kas per cabang keterangan `label()`.
- Komponen: form GET, dua `<select>` (submit on change), link "Bulan ini" bila `!sekarang()`; bulan > bulan ini di tahun berjalan `disabled`.
- Laporan sekolah: tautan ekspor memakai periode (absensi `awal`–`akhir`; pembayaran `bulan` hanya bila per bulan).
- [ ] Tes: `?bulan=11&tahun=2026` → uang masuk November saja; `?bulan=semua&tahun=2026` → total setahun; admin_cabang tetap cabangnya; card pembayaran per periode; filter tampil di setiap dashboard periodik.
- [ ] Suite penuh hijau, `npm run build`, cek visual headless.
