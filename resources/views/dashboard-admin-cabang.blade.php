@extends('layouts.app')

@section('header')
Dashboard Cabang {{ $cabang?->nama_cabang ?? '' }}
@endsection

@section('content')

<x-filter-periode :periode="$periode" :pilihan-tahun="$pilihanTahun" />

@if($cabang)
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6">
    <div class="flex items-center gap-4">
        @if($cabang->logo)
        <img src="{{ asset('storage/' . $cabang->logo) }}" class="w-14 h-14 rounded-lg object-contain bg-gray-50 border border-gray-100 p-1">
        @endif
        <div>
            <h2 class="text-lg font-semibold text-gray-900">{{ $cabang->nama_cabang }}</h2>
            <p class="text-sm text-gray-500">Kode: {{ $cabang->kode_cabang }}{{ $cabang->alamat ? ' - ' . $cabang->alamat : '' }}</p>
        </div>
    </div>
</div>
@endif

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <x-stat-card label="Sekolah" :value="$totalSekolah" icon="home" />
    <x-stat-card label="Peserta" :value="$totalPeserta" icon="users" />
    <x-stat-card label="Instruktur" :value="$totalInstruktur" icon="user-check" />
    <x-stat-card label="Jadwal" :value="$totalJadwal" icon="calendar" />
</div>

<x-finance-summary :uang-masuk="$uangMasuk" :uang-keluar="$uangKeluar" :saldo="$saldo" :periode="$periode->label()" />

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 mb-6">
    <x-grafik class="lg:col-span-2" :judul="'Arus kas · ' . $periode->judulTren()"
        :label="$grafikKas['label']" format="rupiah"
        :seri="[['nama' => 'Kas masuk', 'data' => $grafikKas['masuk']], ['nama' => 'Kas keluar', 'data' => $grafikKas['keluar']]]" />
    <x-meter-pembayaran :data="$meterBayar" :periode="$periode" />
</div>

<x-grafik class="mb-8" :judul="'Tingkat kehadiran peserta · ' . $periode->judulTren()" keterangan="Persentase hadir dari seluruh catatan absensi per bulan"
    jenis="line" format="persen" :max="100" :label="$grafikHadir['label']"
    :seri="[['nama' => 'Kehadiran', 'data' => $grafikHadir['persen']]]" />

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6 mb-8">
    <x-stat-card label="Pembayaran Lunas" :caption="$periode->label()" :value="$pembayaranLunas" icon="check-circle"
        :href="route('pembayaran.index') . '?status=lunas'" />
    <x-stat-card label="Pembayaran Belum Lunas" :caption="$periode->label()" :value="$pembayaranBelum" icon="alert-circle"
        :href="route('pembayaran.index') . '?status=belum'" />
</div>

@endsection
