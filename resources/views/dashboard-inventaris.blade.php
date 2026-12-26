@extends('layouts.app')

@section('header')
Dashboard Inventaris
@endsection

@section('content')

@php
    $rupiah = fn ($v) => 'Rp ' . number_format((int) $v, 0, ',', '.');
    $unitRusak = (int) ($perKondisi['rusak'] ?? 0);
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <x-stat-card label="Jenis aset" :value="number_format($ringkasan->item, 0, ',', '.')" icon="box" />
    <x-stat-card label="Total unit" :value="number_format($ringkasan->unit, 0, ',', '.')" icon="layers" />
    <x-stat-card label="Total nilai aset" :value="$rupiah($ringkasan->nilai)" icon="dollar-sign" />
    <x-stat-card label="Unit rusak" :value="number_format($unitRusak, 0, ',', '.')" icon="tool"
        :value-class="$unitRusak > 0 ? 'text-red-600' : 'text-gray-900'"
        :href="route('aset.index', ['kondisi' => 'rusak'])" link-text="Lihat aset rusak" />
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 mb-6">
    <x-grafik class="lg:col-span-2" judul="Nilai aset per kategori" keterangan="Total harga (harga × jumlah)"
        jenis="barH" format="rupiah" :label="$grafikKategori['label']"
        :seri="[['nama' => 'Nilai aset', 'data' => $grafikKategori['nilai']]]"
        kosong="Belum ada data aset." />

    {{-- kondisi fisik: proporsi unit, ditampilkan sebagai daftar + batang tipis --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <h3 class="text-sm font-semibold text-gray-800">Kondisi fisik</h3>
        <p class="text-xs text-gray-500 mt-0.5 mb-4">Jumlah unit per kondisi</p>
        @foreach(\App\Models\Aset::KONDISI as $kode => $label)
            @php $unit = (int) ($perKondisi[$kode] ?? 0); $persen = $ringkasan->unit > 0 ? $unit / $ringkasan->unit * 100 : 0; @endphp
            <div class="mb-3">
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-gray-600">{{ $label }}</span>
                    <span class="font-semibold text-gray-900 tabular-nums">{{ number_format($unit, 0, ',', '.') }}</span>
                </div>
                <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                    <div class="h-full {{ $kode === 'baik' ? 'bg-[#257de0]' : 'bg-red-500' }}" style="width: {{ $persen }}%"></div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="bg-white rounded-xl border border-gray-200 shadow-sm">
    <div class="px-5 py-4 border-b flex items-center justify-between">
        <h3 class="text-sm font-semibold text-gray-800">Aset yang perlu perhatian</h3>
        <a href="{{ route('aset.index') }}" class="text-xs text-gray-600 hover:text-gray-900 hover:underline">Semua aset →</a>
    </div>
    @forelse($asetRusak as $a)
        <div class="px-5 py-3 flex items-center justify-between gap-3 border-b last:border-0 text-sm">
            <div class="min-w-0">
                <div class="font-medium text-gray-900 truncate">{{ $a->nama }}</div>
                <div class="text-xs text-gray-500 font-mono">{{ $a->kode_aset }} · {{ $a->jumlah }} unit</div>
            </div>
            <span class="shrink-0 px-2 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700">
                {{ $a->label_kondisi }}
            </span>
        </div>
    @empty
        <p class="px-5 py-8 text-center text-sm text-gray-500">Semua aset dalam kondisi baik.</p>
    @endforelse
</div>

@endsection
