@extends('layouts.app')

@section('header')
Dashboard Admin
@endsection

@section('content')

<x-filter-periode :periode="$periode" :pilihan-tahun="$pilihanTahun" />

{{-- ================= SUMMARY CARDS ================= --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-8">
    <x-stat-card label="Sekolah" :value="$totalSekolah" icon="home" />
    <x-stat-card label="Peserta" :value="$totalPeserta" icon="users" />
    <x-stat-card label="Instruktur" :value="$totalInstruktur" icon="user-check" />
    <x-stat-card label="Jadwal" :value="$totalJadwal" icon="calendar" />
    <x-stat-card label="Belum Lunas" :caption="$periode->label()" :value="$pembayaranBelum" icon="alert-circle" />
    <x-stat-card label="Lunas" :caption="$periode->label()" :value="$pembayaranLunas" icon="check-circle" />
</div>

{{-- ================= RINGKASAN KEUANGAN ================= --}}
<x-finance-summary :uang-masuk="$uangMasuk" :uang-keluar="$uangKeluar" :saldo="$saldo" :periode="$periode->label()" />

{{-- ================= GRAFIK ================= --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 mb-6">
    <x-grafik class="lg:col-span-2" :judul="'Arus kas · ' . $periode->judulTren()"
        :label="$grafikKas['label']" format="rupiah"
        :seri="[['nama' => 'Kas masuk', 'data' => $grafikKas['masuk']], ['nama' => 'Kas keluar', 'data' => $grafikKas['keluar']]]" />
    <x-meter-pembayaran :data="$meterBayar" :periode="$periode" />
</div>

<x-grafik class="mb-8" :judul="'Tingkat kehadiran peserta · ' . $periode->judulTren()" keterangan="Persentase hadir dari seluruh catatan absensi per bulan"
    jenis="line" format="persen" :max="100" :label="$grafikHadir['label']"
    :seri="[['nama' => 'Kehadiran', 'data' => $grafikHadir['persen']]]" />

{{-- ================= QUICK ACCESS ================= --}}
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
    <x-quick-links title="Manajemen Pelatihan" icon="grid" :links="[
        'Kelola Sekolah' => route('sekolah.index'),
        'Kelola Home Private' => route('home-private.index'),
    ]" />

    <x-quick-links title="Akademik" icon="book-open" :links="[
        'Materi' => route('admin.materi.index'),
        'Jadwal' => route('jadwal.index'),
        'Rapor' => route('admin.rapor-tugas.index'),
    ]" />

    <x-quick-links title="Keuangan" icon="credit-card" :links="[
        'Pembayaran' => route('pembayaran.index'),
        'Rekap Pembayaran' => route('pembayaran.rekap'),
        'Pengeluaran' => route('keuangan.index'),
    ]" />
</div>

@endsection
