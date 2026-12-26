<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CabangController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AdminRaporVerifikasiController;
use App\Http\Controllers\PesertaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SekolahController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomePrivateController;
use App\Http\Controllers\IndikatorKompetensiController;
use App\Http\Controllers\InstrukturRaporController;
use App\Http\Controllers\InstrukturRaporTugasController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\KompetensiController;
use App\Http\Controllers\MateriModulController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\RaporController;
use App\Http\Controllers\RaporTugasController;
use App\Models\Rapor;

// File ini dimuat dengan awalan /internal (lihat bootstrap/app.php).
Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('auth')->get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:superadmin,admin,admin_cabang'])->group(function () {
    Route::resource('sekolah', SekolahController::class)->only(['index', 'store', 'update', 'destroy'])->middleware(['permission:sekolah,read']);

    Route::get('/sekolah/{sekolah}/peserta', [PesertaController::class, 'bySekolah'])
    ->name('peserta.bySekolah');
});

// ================= TEMPLATE RAPOR (per cabang) =================
Route::middleware(['auth', 'role:superadmin,admin,admin_cabang,sekretaris'])->group(function () {
    Route::get('/template-rapor', [\App\Http\Controllers\RaporTemplateController::class, 'edit'])
        ->name('rapor-template.edit')->middleware('permission:template-rapor,read');
    Route::put('/template-rapor', [\App\Http\Controllers\RaporTemplateController::class, 'update'])
        ->name('rapor-template.update')->middleware('permission:template-rapor,update');
    // hapus = kembali memakai template yang lebih umum (bukan menghapus data rapor)
    Route::delete('/template-rapor', [\App\Http\Controllers\RaporTemplateController::class, 'destroy'])
        ->name('rapor-template.destroy')->middleware('permission:template-rapor,update');
    Route::get('/template-rapor/pratinjau', [\App\Http\Controllers\RaporTemplateController::class, 'pratinjau'])
        ->name('rapor-template.pratinjau')->middleware('permission:template-rapor,read');
});

// Komponen penilaian rapor: satu daftar untuk semua cabang → hanya superadmin & admin
Route::middleware(['auth', 'role:superadmin,admin'])->group(function () {
    Route::post('/komponen-penilaian', [\App\Http\Controllers\KomponenPenilaianController::class, 'store'])->name('komponen-penilaian.store');
    Route::put('/komponen-penilaian/{komponen}', [\App\Http\Controllers\KomponenPenilaianController::class, 'update'])->name('komponen-penilaian.update');
    Route::delete('/komponen-penilaian/{komponen}', [\App\Http\Controllers\KomponenPenilaianController::class, 'destroy'])->name('komponen-penilaian.destroy');
});

// ================= INVENTARIS: data aset per cabang =================
Route::middleware(['auth', 'role:superadmin,admin,admin_cabang,academic_development'])->group(function () {
    Route::get('/aset', [\App\Http\Controllers\AsetController::class, 'index'])
        ->name('aset.index')->middleware('permission:aset,read');
    Route::post('/aset', [\App\Http\Controllers\AsetController::class, 'store'])
        ->name('aset.store')->middleware('permission:aset,create');
    Route::put('/aset/{aset}', [\App\Http\Controllers\AsetController::class, 'update'])
        ->name('aset.update')->middleware('permission:aset,update');
    Route::delete('/aset/{aset}', [\App\Http\Controllers\AsetController::class, 'destroy'])
        ->name('aset.destroy')->middleware('permission:aset,delete');
});

// Log aktivitas: superadmin/admin melihat semua, admin cabang hanya cabangnya.
Route::middleware(['auth', 'role:superadmin,admin,admin_cabang'])
    ->get('/log-aktivitas', [\App\Http\Controllers\ActivityLogController::class, 'index'])
    ->name('log-aktivitas.index');

// Cabang & hak akses mengatur seluruh sistem: hanya superadmin.
Route::middleware(['auth', 'role:superadmin'])->group(function () {
    Route::resource('cabang', CabangController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
    Route::put('/permissions', [PermissionController::class, 'update'])->name('permissions.update');
    Route::post('/permissions/toggle-module', [PermissionController::class, 'toggleModule'])->name('permissions.toggle-module');
});

// ================= RAPOR =================
// Rapor hanya dibuat lewat Penugasan Rapor, diisi instruktur (/instruktur/rapor/...),
// lalu diverifikasi admin. Jalur admin di sini tinggal cetak.
Route::middleware(['auth', 'role:superadmin,admin,admin_cabang,sekretaris'])->group(function () {
    Route::get('/rapor/{rapor}/cetak',
        [RaporController::class, 'cetak']
    )->name('rapor.cetak')->middleware('catat-unduhan')
    ->middleware('permission:rapor,read');
});

Route::prefix('admin')->middleware(['auth', 'role:superadmin,admin,admin_cabang,sekretaris'])->group(function () {

        Route::get('/rapor-tugas', 
            [RaporTugasController::class, 'index']
        )->name('admin.rapor-tugas.index');

        Route::post('/rapor-tugas', 
            [RaporTugasController::class, 'store']
        )->name('admin.rapor-tugas.store');

        Route::get('/rapor-tugas/{raporTugas}', 
            [RaporTugasController::class, 'show']
        )->name('admin.rapor-tugas.show');

        Route::get('/rapor-tugas/{raporTugas}/edit',
            [RaporTugasController::class, 'edit']
        )->name('admin.rapor-tugas.edit')
        ->middleware('permission:rapor-tugas,update');

        Route::put('/rapor-tugas/{raporTugas}',
            [RaporTugasController::class, 'update']
        )->name('admin.rapor-tugas.update')
        ->middleware('permission:rapor-tugas,update');

        Route::delete('/rapor-tugas/{raporTugas}',
            [RaporTugasController::class, 'destroy']
        )->name('admin.rapor-tugas.destroy')
        ->middleware('permission:rapor-tugas,delete');

    });

    Route::prefix('instruktur')->middleware(['auth','role:instruktur'])->group(function () {

        // Daftar tugas rapor
        Route::get('/rapor-tugas',
            [InstrukturRaporTugasController::class, 'index']
        )->name('instruktur.rapor-tugas.index');

        // Detail tugas rapor (list peserta)
        Route::get('/rapor-tugas/{raporTugas}',
            [InstrukturRaporTugasController::class, 'show']
        )->name('instruktur.rapor-tugas.show');

        // Form isi rapor (reuse _form.blade)
        Route::get(
            '/rapor-tugas/{raporTugas}/peserta/{peserta}/rapor',
            [InstrukturRaporController::class, 'edit']
        )->name('instruktur.rapor.edit');

        // Simpan / update rapor
        Route::post(
            '/rapor-tugas/{raporTugas}/peserta/{peserta}/rapor',
            [InstrukturRaporController::class, 'store']
        )->name('instruktur.rapor.store');

        // Submit rapor (ubah status ke submitted)
        Route::post(
            '/rapor/{rapor}/submit',
            [InstrukturRaporController::class, 'submit']
        )->name('instruktur.rapor.submit');

        Route::get(
            '/rapor/{rapor}/cetak',
            [RaporController::class, 'cetakInstruktur']
        )->name('instruktur.rapor.cetak')->middleware('catat-unduhan');
});

Route::prefix('admin')
    ->middleware(['auth','role:superadmin,admin,admin_cabang,sekretaris'])
    ->group(function () {

        Route::get(
            '/rapor/{rapor}/verifikasi',
            [AdminRaporVerifikasiController::class, 'show']
        )->name('admin.rapor.verifikasi.show');

        Route::patch(
            '/rapor/{rapor}/verifikasi',
            [AdminRaporVerifikasiController::class, 'approve']
        )->name('admin.rapor.verifikasi.approve');

        Route::patch(
            '/rapor/{rapor}/revisi',
            [AdminRaporVerifikasiController::class, 'revision']
        )->name('admin.rapor.verifikasi.revision');

        Route::patch(
            '/admin/rapor-tugas/{raporTugas}/verifikasi-semua',
            [AdminRaporVerifikasiController::class, 'approveAll']
        )->name('admin.rapor.verifikasi.approveAll');


    });





Route::middleware(['auth','role:superadmin,admin,admin_cabang'])->group(function () {

   Route::get('/sekolah/{sekolah}/peserta',
            [PesertaController::class, 'index'])
            ->name('sekolah.peserta.index');

        Route::post('/sekolah/{sekolah}/peserta',
            [PesertaController::class, 'store'])
            ->name('sekolah.peserta.store');

        Route::patch('/peserta/{peserta}',
            [PesertaController::class, 'update'])
            ->name('peserta.update');

        Route::delete('/peserta/{peserta}',
            [PesertaController::class, 'destroy'])
            ->name('peserta.destroy');

        Route::post('/sekolah/{sekolah}/peserta/import',
            [PesertaController::class, 'import'])
            ->name('sekolah.peserta.import');

        Route::get('/peserta/template/download',
            [PesertaController::class, 'downloadTemplate'])
            ->name('peserta.template.download');

        Route::post(
            '/sekolah/{sekolah}/peserta/import',
            [PesertaController::class, 'import']
        )->name('peserta.import');

});

Route::middleware(['auth','role:superadmin,admin,admin_cabang,bendahara'])->group(function () {
        Route::get('keuangan/cashflow', [KeuanganController::class, 'cashflow'])->name('keuangan.cashflow')->middleware(['permission:keuangan,read']);
    Route::resource('keuangan', KeuanganController::class)->only(['index', 'store', 'update', 'destroy'])->middleware(['permission:keuangan,read']);
        Route::get('keuangan/gaji-instruktur', [KeuanganController::class, 'gajiInstruktur'])->name('keuangan.gaji.instruktur')->middleware(['permission:keuangan,read']);
        Route::post('keuangan/gaji-instruktur/bayar', [KeuanganController::class, 'bayarGajiInstruktur'])->name('keuangan.gaji.bayar')->middleware(['permission:keuangan,create']);
});

Route::middleware(['auth', 'role:superadmin,admin,admin_cabang'])->group(function () {

        Route::resource('tarif-gaji', \App\Http\Controllers\TarifGajiController::class)
            ->only(['store', 'update', 'destroy'])->middleware(['permission:tarif-gaji,read']);
            
    });

    Route::middleware(['auth', 'role:superadmin,admin,admin_cabang'])
    ->post('tarif-gaji/quick-store',
        [\App\Http\Controllers\TarifGajiController::class, 'quickStore']
    )->name('tarif-gaji.quick-store')
    ->middleware('permission:tarif-gaji,create');



Route::middleware(['auth','role:superadmin,admin,admin_cabang'])->group(function () {

    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy'])->middleware(['permission:users,read']);
    Route::resource('home-private', HomePrivateController::class)->only(['index', 'store', 'update', 'destroy'])->middleware(['permission:home-private,read']);

});


// Jadwal: semua role operasional, kecuali academic development.
Route::middleware(['auth', 'role:superadmin,admin,admin_cabang,admin_sekolah,instruktur,bendahara,sekretaris'])->group(function () {

    Route::get('/jadwal', [JadwalController::class, 'index'])
        ->name('jadwal.index');

    Route::middleware('role:superadmin,admin,admin_cabang,sekretaris')->group(function () {

        Route::post('/jadwal', [JadwalController::class, 'store'])
            ->name('jadwal.store')
            ->middleware('permission:jadwal,create');

        Route::match(['PATCH', 'POST', 'PUT'], '/jadwal/{jadwal}/batalkan',
            [JadwalController::class, 'batalkan']
        )->name('jadwal.batalkan')
        ->middleware('permission:jadwal,update')
        ->where('jadwal', '[0-9]+');

        Route::match(['PUT', 'POST'], '/jadwal/{jadwal?}', [JadwalController::class, 'update'])
            ->name('jadwal.update')
            ->middleware('permission:jadwal,update')
            ->where('jadwal', '[0-9]+');

        Route::delete('/jadwal/{jadwal}', [JadwalController::class, 'destroy'])
            ->name('jadwal.destroy')
            ->middleware('permission:jadwal,delete');
            
        Route::post('/jadwal/recurring', [JadwalController::class, 'storeRecurring'])
            ->name('jadwal.recurring')
            ->middleware('permission:jadwal,create');
    });
});

Route::middleware(['auth'])->group(function () {

    Route::get('/absensi/jadwal/{jadwal}', [AbsensiController::class, 'index'])
        ->name('absensi.index')
        ->middleware('permission:absensi,read');

    Route::post('/absensi/jadwal/{jadwal}', [AbsensiController::class, 'store'])
        ->name('absensi.store')
        ->middleware('permission:absensi,create');

    // Absensi peserta tersimpan per klik + sinkron antar instruktur (polling)
    Route::get('/absensi/jadwal/{jadwal}/langsung', [\App\Http\Controllers\AbsensiLangsungController::class, 'data'])
        ->name('absensi.langsung.data')
        ->middleware('permission:absensi,read');
    Route::post('/absensi/jadwal/{jadwal}/langsung', [\App\Http\Controllers\AbsensiLangsungController::class, 'simpan'])
        ->name('absensi.langsung.simpan')
        ->middleware('permission:absensi,create');
    Route::post('/absensi/jadwal/{jadwal}/sisa-alfa', [\App\Http\Controllers\AbsensiLangsungController::class, 'tandaiSisaAlfa'])
        ->name('absensi.langsung.sisa-alfa')
        ->middleware('permission:absensi,create');

    Route::post('jadwal/{jadwal}/absensi-instruktur', [\App\Http\Controllers\AbsensiInstrukturController::class, 'store'])->name('instruktur.absensi.store');

});

// CRUD absensi oleh admin/sekretaris
Route::middleware(['auth', 'role:superadmin,admin,admin_cabang,sekretaris'])->group(function () {
    Route::put('/absensi/{absensi}', [AbsensiController::class, 'update'])->name('absensi.update');
    Route::delete('/absensi/{absensi}', [AbsensiController::class, 'destroy'])->name('absensi.destroy');
    Route::put('/absensi-instruktur/{absensiInstruktur}', [\App\Http\Controllers\AbsensiInstrukturController::class, 'update'])->name('absensi-instruktur.update');
    Route::delete('/absensi-instruktur/{absensiInstruktur}', [\App\Http\Controllers\AbsensiInstrukturController::class, 'destroy'])->name('absensi-instruktur.destroy');
});

// Route::get('/materi/modul/{modul}/download',[MateriModulController::class, 'download'])->name('materi.modul.download')->middleware('auth');
// Route::get('/materi/{materi}/modul', [MateriModulController::class, 'index'])->name('materi.modul.index');


// ================= REKAP ABSENSI (berisi data pribadi peserta: wajib login) =================
Route::middleware(['auth', 'role:superadmin,admin,admin_cabang,sekretaris,bendahara,admin_sekolah', 'permission:absensi,read'])->group(function () {
    Route::get('/rekap-absensi/filter', [AbsensiController::class, 'rekapFilter'])
        ->name('absensi.rekap.filter');

    Route::get('/absensi/rekap/export-pdf',
        [AbsensiController::class, 'exportRekapPdf']
    )->name('absensi.rekap.export-pdf')->middleware('catat-unduhan');

    Route::get('/absensi/rekap/export-excel',
        [AbsensiController::class, 'exportRekapExcel']
    )->name('absensi.rekap.export-excel')->middleware('catat-unduhan');
});

// ================= PEMBAYARAN (instruktur tidak punya akses) =================
Route::middleware(['auth', 'role:superadmin,admin,admin_cabang,bendahara,sekretaris,admin_sekolah'])->group(function () {

    // Input pembayaran bulanan
    Route::get('/pembayaran', [PembayaranController::class, 'index'])
        ->name('pembayaran.index')
        ->middleware('permission:pembayaran,read');

    Route::post('/pembayaran', [PembayaranController::class, 'store'])
        ->name('pembayaran.store')
        ->middleware('permission:pembayaran,create');

    // Rekap pembayaran
    Route::get('/pembayaran/rekap', [PembayaranController::class, 'rekap'])
        ->name('pembayaran.rekap')
        ->middleware('permission:pembayaran,read');

    // Export PDF rekap
    Route::get('/pembayaran/rekap/export-pdf', [PembayaranController::class, 'exportRekapPdf'])
        ->name('pembayaran.rekap.export-pdf')->middleware('catat-unduhan')
        ->middleware('permission:pembayaran,read');

    Route::get('/pembayaran/rekap/export-excel', [PembayaranController::class, 'exportRekapExcel'])
        ->name('pembayaran.rekap.export-excel')->middleware('catat-unduhan')
        ->middleware('permission:pembayaran,read');

    Route::get('/pembayaran/invoice', [PembayaranController::class, 'invoiceForm'])
        ->name('pembayaran.invoice.form')
        ->middleware('permission:pembayaran,read');

    Route::post('/pembayaran/invoice/check', [PembayaranController::class, 'checkInvoiceData'])
        ->name('pembayaran.invoice.check')
        ->middleware('permission:pembayaran,read');

    Route::get('/pembayaran/invoice/pdf', [PembayaranController::class, 'invoicePdf'])
        ->name('pembayaran.invoice.pdf')->middleware('catat-unduhan')
        ->middleware('permission:pembayaran,read');
});

Route::prefix('admin')
    ->middleware(['auth', 'role:superadmin,admin,admin_cabang,sekretaris,instruktur'])
    ->group(function () {

    /* ================= MATERI ================= */
    Route::get('materi', [MateriController::class, 'index'])
        ->name('admin.materi.index')
        ->middleware('permission:materi,read');

    Route::post('materi', [MateriController::class, 'store'])
        ->name('admin.materi.store')
        ->middleware('permission:materi,create');

    Route::put('materi/{materi}', [MateriController::class, 'update'])
        ->name('admin.materi.update')
        ->middleware('permission:materi,update');

    Route::delete('materi/{materi}', [MateriController::class, 'destroy'])
        ->name('admin.materi.destroy')
        ->middleware('permission:materi,delete');

    /* ================= MODUL ================= */
    Route::get('materi/{materi}/modul', [MateriModulController::class, 'index'])
        ->name('materi.modul.index')
        ->middleware('permission:materi,read');

    Route::post('materi/{materi}/modul', [MateriModulController::class, 'store'])
        ->name('materi.modul.store')
        ->middleware('permission:materi,create');

    Route::put('materi/modul/{modul}', [MateriModulController::class, 'update'])
        ->name('materi.modul.update')
        ->middleware('permission:materi,update');

    Route::delete('materi/modul/{modul}', [MateriModulController::class, 'destroy'])
        ->name('materi.modul.destroy')
        ->middleware('permission:materi,delete');

    Route::get('materi/modul/{modul}/download', [MateriModulController::class, 'download'])
        ->name('materi.modul.download')
        ->middleware('permission:materi,read');

    Route::get('materi/modul/{modul}/preview', [MateriModulController::class, 'preview'])
        ->name('materi.modul.preview')
        ->middleware('permission:materi,read');

    /* ================= KOMPETENSI ================= */
    Route::prefix('materi/{materi}/kompetensi')->group(function () {

        Route::get('/', [KompetensiController::class, 'index'])
            ->name('materi.kompetensi.index')
            ->middleware('permission:materi,read');

        Route::post('/', [KompetensiController::class, 'store'])
            ->name('materi.kompetensi.store')
            ->middleware('permission:materi,create');

        Route::put('{kompetensi}', [KompetensiController::class, 'update'])
            ->name('materi.kompetensi.update')
            ->middleware('permission:materi,update');

        Route::delete('{kompetensi}', [KompetensiController::class, 'destroy'])
            ->name('materi.kompetensi.destroy')
            ->middleware('permission:materi,delete');

        /* ========== INDIKATOR (NESTED PALING DALAM) ========== */
        Route::get('{kompetensi}/indikator', [IndikatorKompetensiController::class, 'index'])
            ->name('materi.kompetensi.indikator.index')
            ->middleware('permission:materi,read');

        // halaman create/edit indikator tidak ada: tambah & ubah memakai modal di halaman index
        Route::post('{kompetensi}/indikator', [IndikatorKompetensiController::class, 'store'])
            ->name('materi.kompetensi.indikator.store')
            ->middleware('permission:materi,create');

        Route::put('{kompetensi}/indikator/{indikator}', [IndikatorKompetensiController::class, 'update'])
            ->name('materi.kompetensi.indikator.update')
            ->middleware('permission:materi,update');

        Route::delete('{kompetensi}/indikator/{indikator}', [IndikatorKompetensiController::class, 'destroy'])
            ->name('materi.kompetensi.indikator.destroy')
            ->middleware('permission:materi,delete');
    });

});






require __DIR__.'/auth.php';


// ================= KONTEN WEBSITE PUBLIK (marketing) =================
Route::middleware(['auth', 'role:superadmin,admin,marketing'])
    ->prefix('konten-website')->name('konten.')->group(function () {
        Route::get('/', \App\Http\Controllers\Konten\KontenIndexController::class)
            ->name('index')->middleware('permission:konten-website,read');

        Route::controller(\App\Http\Controllers\Konten\PengaturanSitusController::class)->group(function () {
            Route::get('/pengaturan', 'edit')->name('pengaturan.edit')->middleware('permission:konten-website,read');
            Route::put('/pengaturan', 'update')->name('pengaturan.update')->middleware('permission:konten-website,update');
        });

        Route::controller(\App\Http\Controllers\Konten\KompetisiController::class)
            ->prefix('kompetisi')->name('kompetisi.')->group(function () {
                Route::get('/', 'index')->name('index')->middleware('permission:konten-website,read');
                Route::get('/tambah', 'create')->name('create')->middleware('permission:konten-website,create');
                Route::post('/', 'store')->name('store')->middleware('permission:konten-website,create');
                Route::get('/{kompetisi}/ubah', 'edit')->name('edit')->middleware('permission:konten-website,read');
                Route::put('/{kompetisi}', 'update')->name('update')->middleware('permission:konten-website,update');
                Route::delete('/{kompetisi}', 'destroy')->name('destroy')->middleware('permission:konten-website,delete');
                Route::post('/{kompetisi}/foto', 'simpanFoto')->name('foto.store')->middleware('permission:konten-website,update');
                Route::delete('/{kompetisi}/foto/{foto}', 'hapusFoto')->name('foto.destroy')->middleware('permission:konten-website,update');
                Route::post('/{kompetisi}/juara', 'simpanJuara')->name('juara.store')->middleware('permission:konten-website,update');
                Route::delete('/{kompetisi}/juara/{juara}', 'hapusJuara')->name('juara.destroy')->middleware('permission:konten-website,update');
            });

        Route::controller(\App\Http\Controllers\Konten\DaftarKontenController::class)
            ->prefix('daftar/{jenis}')->name('daftar.')
            ->whereIn('jenis', array_keys(\App\Support\JenisKonten::semua()))
            ->group(function () {
                Route::get('/', 'index')->name('index')->middleware('permission:konten-website,read');
                Route::post('/', 'store')->name('store')->middleware('permission:konten-website,create');
                Route::post('/urutan', 'urutan')->name('urutan')->middleware('permission:konten-website,update');
                Route::put('/{id}', 'update')->name('update')->whereNumber('id')->middleware('permission:konten-website,update');
                Route::delete('/{id}', 'destroy')->name('destroy')->whereNumber('id')->middleware('permission:konten-website,delete');
            });
    });
