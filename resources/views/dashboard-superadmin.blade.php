@extends('layouts.app')

@section('header')
Dashboard Superadmin - Monitoring Semua Cabang
@endsection

@section('content')

<x-filter-periode :periode="$periode" :pilihan-tahun="$pilihanTahun" />

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <x-stat-card label="Total Cabang" :value="$totalCabang" icon="grid" />
    <x-stat-card label="Total Sekolah" :value="$totalSekolah" icon="home" />
    <x-stat-card label="Total Peserta" :value="$totalPeserta" icon="users" />
    <x-stat-card label="Total Instruktur" :value="$totalInstruktur" icon="user-check" />
</div>

<x-finance-summary :uang-masuk="$uangMasuk" :uang-keluar="$uangKeluar" :saldo="$saldo" :periode="$periode->label()" />

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 mb-6">
    <x-grafik class="lg:col-span-2" :judul="'Arus kas · ' . $periode->judulTren()" keterangan="Semua cabang"
        :label="$grafikKas['label']" format="rupiah"
        :seri="[['nama' => 'Kas masuk', 'data' => $grafikKas['masuk']], ['nama' => 'Kas keluar', 'data' => $grafikKas['keluar']]]" />
    <x-meter-pembayaran :data="$meterBayar" :periode="$periode" />
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 mb-8">
    <x-grafik :judul="'Tingkat kehadiran peserta · ' . $periode->judulTren()" keterangan="Persentase hadir dari seluruh catatan absensi per bulan"
        jenis="line" format="persen" :max="100" :label="$grafikHadir['label']"
        :seri="[['nama' => 'Kehadiran', 'data' => $grafikHadir['persen']]]" />
    <x-grafik judul="Kas masuk per cabang" :keterangan="$periode->label()"
        jenis="barH" format="rupiah" :label="$grafikPerCabang['label']"
        :seri="[['nama' => 'Kas masuk', 'data' => $grafikPerCabang['nilai']]]" />
</div>

<h3 class="text-base sm:text-lg font-semibold text-gray-700 mb-4">Monitoring per Cabang</h3>

<div class="overflow-x-auto bg-white rounded-xl border border-gray-200 shadow-sm">
    <table class="tabel-hp w-full text-sm min-w-[640px]">
        <thead class="bg-gray-50 border-b">
            <tr class="text-gray-600 uppercase text-xs tracking-wider">
                <th class="px-3 sm:px-4 py-3 text-left">Cabang</th>
                <th class="px-3 sm:px-4 py-3 text-center">Kode</th>
                <th class="px-3 sm:px-4 py-3 text-center">Sekolah</th>
                <th class="px-3 sm:px-4 py-3 text-center">User</th>
                <th class="px-3 sm:px-4 py-3 text-center">Jadwal</th>
                <th class="px-3 sm:px-4 py-3 text-center">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y">
        @foreach($cabangs as $cb)
            <tr class="hover:bg-gray-50">
                <td class="px-3 sm:px-4 py-3 font-medium">
                    <div class="flex items-center gap-2">
                        @if($cb->logo)
                        <img src="{{ asset('storage/' . $cb->logo) }}" class="w-8 h-8 rounded object-contain shrink-0">
                        @endif
                        <span class="whitespace-nowrap">{{ $cb->nama_cabang }}</span>
                    </div>
                </td>
                <td class="px-3 sm:px-4 py-3 text-center font-mono">{{ $cb->kode_cabang }}</td>
                <td class="px-3 sm:px-4 py-3 text-center">{{ $cb->sekolahs_count }}</td>
                <td class="px-3 sm:px-4 py-3 text-center">{{ $cb->users_count }}</td>
                <td class="px-3 sm:px-4 py-3 text-center">{{ $cb->jadwals_count }}</td>
                <td class="px-3 sm:px-4 py-3 text-center">
                    @if($cb->is_aktif)
                    <span class="px-2 py-1 rounded-full text-xs bg-green-100 text-green-700 whitespace-nowrap">Aktif</span>
                    @else
                    <span class="px-2 py-1 rounded-full text-xs bg-red-100 text-red-700 whitespace-nowrap">Nonaktif</span>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

@endsection
