@extends('layouts.app')

@section('header')
Dashboard Admin Sekolah
@endsection

@section('content')

<x-filter-periode :periode="$periode" :pilihan-tahun="$pilihanTahun" />

{{-- INFO SEKOLAH --}}
<x-stat-card class="mb-6" label="Sekolah" icon="home"
    :value="Auth::user()->sekolah->nama_sekolah ?? '-'"
    :caption="'Periode ' . $periode->label()" />

{{-- RINGKASAN --}}
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
    <x-stat-card label="Total Absensi" :caption="$periode->label()" :value="$rekapAbsensi" icon="clipboard"
        :href="route('absensi.rekap.filter', ['sekolah_id' => Auth::user()->sekolah_id])"
        link-text="Lihat Rekap Absensi" />

    <x-stat-card label="Pembayaran Lunas" :caption="$periode->label()" :value="'Rp ' . number_format($totalPembayaran, 0, ',', '.')" icon="credit-card"
        :href="route('pembayaran.rekap', ['sekolah_id' => Auth::user()->sekolah_id])"
        link-text="Lihat Rekap Pembayaran" />
</div>

{{-- GRAFIK --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 mb-6">
    <x-grafik class="lg:col-span-2" :judul="'Tingkat kehadiran peserta · ' . $periode->judulTren()" keterangan="Persentase hadir per bulan di sekolah Anda"
        jenis="line" format="persen" :max="100" :label="$grafikHadir['label']"
        :seri="[['nama' => 'Kehadiran', 'data' => $grafikHadir['persen']]]" />
    <x-meter-pembayaran :data="$meterBayar" :periode="$periode" />
</div>

{{-- CETAK LAPORAN --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
    <h3 class="font-semibold text-base text-gray-800 mb-4 flex items-center gap-3">
        <span class="p-2 rounded-lg bg-gray-100">
            <i data-feather="file-text" class="w-4 h-4 text-gray-600"></i>
        </span>
        Laporan {{ $periode->label() }}
    </h3>

    <div class="flex flex-col sm:flex-row gap-3">
        <a href="{{ route('absensi.rekap.export-pdf', [
                'sekolah_id' => Auth::user()->sekolah_id,
                'tanggal_mulai' => $periode->awal()->toDateString(),
                'tanggal_selesai' => $periode->akhir()->toDateString()
            ]) }}"
           target="_blank"
           class="inline-flex items-center justify-center gap-2 bg-gray-900 hover:bg-gray-800 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition">
            <i data-feather="printer" class="w-4 h-4"></i>
            Cetak Rekap Absensi
        </a>

        <a href="{{ route('pembayaran.rekap.export-pdf', [
                'sekolah_id' => Auth::user()->sekolah_id,
                'tahun' => $periode->tahun,
                ...($periode->setahun() ? [] : ['bulan' => $periode->bulan]),
            ]) }}"
           target="_blank"
           class="inline-flex items-center justify-center gap-2 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium px-4 py-2.5 rounded-lg transition">
            <i data-feather="printer" class="w-4 h-4"></i>
            Cetak Rekap Pembayaran
        </a>
    </div>
</div>

@endsection
