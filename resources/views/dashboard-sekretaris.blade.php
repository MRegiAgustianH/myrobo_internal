@extends('layouts.app')

@section('header')
Dashboard Sekretaris
@endsection

@section('content')

<x-filter-periode :periode="$periode" :pilihan-tahun="$pilihanTahun" />

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <x-stat-card label="Sekolah" :value="$totalSekolah" icon="home" />
    <x-stat-card label="Instruktur" :value="$totalInstruktur" icon="user-check" />
    <x-stat-card label="Tugas Rapor" :value="$totalTugas" icon="file-text" />
    <x-stat-card label="Tugas Pending" :value="$tugasPending" icon="clock" />
</div>

{{-- JADWAL & RAPOR STATS --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <x-stat-card label="Total Jadwal" :value="$totalJadwal" icon="calendar" />
    <x-stat-card label="Jadwal Hari Ini" :value="$jadwalHariIni" icon="sun" />
    <x-stat-card label="Jadwal Minggu Ini" :value="$jadwalMingguIni" icon="layers" />
    <x-stat-card label="Rapor Menunggu Validasi" :value="$raporMenungguValidasi" icon="alert-circle" />
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
    <x-stat-card label="Rapor Disetujui" :value="$raporDisetujui" icon="check-circle" />
    <x-stat-card label="Tugas In Progress" :value="$tugasInProgress" icon="loader" />
</div>

{{-- GRAFIK --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 mb-8">
    <x-grafik :judul="'Tingkat kehadiran peserta · ' . $periode->judulTren()" keterangan="Persentase hadir dari seluruh catatan absensi per bulan"
        jenis="line" format="persen" :max="100" :label="$grafikHadir['label']"
        :seri="[['nama' => 'Kehadiran', 'data' => $grafikHadir['persen']]]" />
    <x-grafik judul="Status rapor" keterangan="Jumlah rapor di setiap tahap"
        jenis="barH" :label="$grafikRapor['label']"
        :seri="[['nama' => 'Rapor', 'data' => $grafikRapor['nilai']]]"
        kosong="Belum ada rapor yang dibuat." />
</div>

{{-- QUICK ACCESS --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <x-quick-links title="Penjadwalan" icon="calendar" :links="[
        'Kelola Jadwal' => route('jadwal.index'),
        'Rekap Absensi' => route('absensi.rekap.filter'),
    ]" />

    <x-quick-links title="Akademik" icon="book-open" :links="[
        'Penugasan Rapor' => route('admin.rapor-tugas.index'),
    ]" />
</div>

@endsection
