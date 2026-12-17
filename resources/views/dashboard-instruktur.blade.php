@extends('layouts.app')

@section('header')
Dashboard Instruktur
@endsection

@section('content')

{{-- PROFIL RINGKAS --}}
<x-stat-card class="mb-6" label="Selamat datang" :value="Auth::user()->name" caption="Instruktur" icon="user-check" />

{{-- JADWAL HARI INI --}}
<div class="mb-8">
    <h2 class="text-sm font-semibold text-gray-800 mb-3 flex items-center gap-2">
        <i data-feather="calendar" class="w-4 h-4 text-gray-500"></i>
        Jadwal Hari Ini
    </h2>

    @forelse($jadwalsHariIni as $j)
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-3 hover:shadow-md transition-shadow duration-200">
            <p class="font-semibold text-sm text-gray-900">{{ $j->nama_kegiatan }}</p>

            <div class="mt-2 text-xs text-gray-500 space-y-1">
                <p class="flex items-center gap-2">
                    <i data-feather="home" class="w-3.5 h-3.5"></i>
                    {{ $j->sekolah?->nama_sekolah ?? 'Home Private' }}
                </p>
                <p class="flex items-center gap-2">
                    <i data-feather="clock" class="w-3.5 h-3.5"></i>
                    {{ $j->jam_mulai }} – {{ $j->jam_selesai }}
                </p>
            </div>

            <a href="{{ route('absensi.index', $j->id) }}"
               class="inline-flex items-center gap-2 mt-4 bg-gray-900 hover:bg-gray-800 text-white text-xs font-medium px-4 py-2 rounded-lg transition">
                <i data-feather="edit-3" class="w-3.5 h-3.5"></i>
                Isi Absensi
            </a>
        </div>
    @empty
        <div class="bg-white border border-dashed border-gray-300 text-center text-sm text-gray-500 py-6 rounded-xl">
            Tidak ada jadwal hari ini
        </div>
    @endforelse
</div>

{{-- JADWAL 7 HARI KE DEPAN --}}
<div>
    <h2 class="text-sm font-semibold text-gray-800 mb-3 flex items-center gap-2">
        <i data-feather="layers" class="w-4 h-4 text-gray-500"></i>
        Jadwal Minggu Ini
    </h2>

    <div class="space-y-3">
        @forelse($jadwalsMingguan as $j)
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 hover:shadow-md transition-shadow duration-200">
                <div>
                    <p class="font-semibold text-sm text-gray-900">{{ $j->nama_kegiatan }}</p>
                    <p class="text-xs text-gray-500 mt-0.5">
                        {{ \Carbon\Carbon::parse($j->tanggal_mulai)->format('d M Y') }}
                        • {{ $j->jam_mulai }} – {{ $j->jam_selesai }}
                    </p>
                </div>

                <span class="text-xs bg-gray-100 px-3 py-1 rounded-full text-gray-700 font-medium whitespace-nowrap self-start sm:self-auto">
                    {{ $j->sekolah?->nama_sekolah ?? 'Home Private' }}
                </span>
            </div>
        @empty
            <div class="bg-white border border-dashed border-gray-300 text-center text-sm text-gray-500 py-5 rounded-xl">
                Tidak ada jadwal minggu ini
            </div>
        @endforelse
    </div>
</div>

@endsection
