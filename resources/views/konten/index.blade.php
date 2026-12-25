@extends('layouts.app')

@section('header')
Konten Website
@endsection

@section('content')
@include('konten._flash')

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <p class="text-gray-700 text-sm max-w-2xl">
        Isi website publik MyRobo. Setiap perubahan langsung tampil di website. Bagian yang belum punya isi otomatis disembunyikan.
    </p>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('konten.pengaturan.edit') }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 text-gray-800 hover:bg-gray-50 text-sm">
            <i data-feather="settings" class="w-4 h-4"></i> Pengaturan & WhatsApp
        </a>
        <a href="{{ url('/') }}" target="_blank" rel="noopener"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 text-gray-800 hover:bg-gray-50 text-sm">
            <i data-feather="external-link" class="w-4 h-4"></i> Buka website
        </a>
    </div>
</div>

@if($waKosong)
<div class="mb-4 p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm" role="status">
    Nomor WhatsApp admin belum diisi, jadi tombol "Coba Kelas Gratis" belum tampil di website.
    <a href="{{ route('konten.pengaturan.edit') }}" class="underline font-medium">Isi sekarang</a>
</div>
@endif

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <a href="{{ route('konten.kompetisi.index') }}"
       class="block bg-white rounded-xl border border-gray-200 shadow-sm p-5 hover:border-gray-400 focus-visible:outline focus-visible:outline-2 focus-visible:outline-gray-900">
        <p class="font-semibold text-gray-900">Kompetisi & Prestasi</p>
        <p class="text-sm text-gray-600 mt-1">{{ $kompetisi['total'] }} event, {{ $kompetisi['tampil'] }} tampil</p>
    </a>
    @foreach($daftar as $jenis => $d)
    <a href="{{ route('konten.daftar.index', $jenis) }}"
       class="block bg-white rounded-xl border border-gray-200 shadow-sm p-5 hover:border-gray-400 focus-visible:outline focus-visible:outline-2 focus-visible:outline-gray-900">
        <p class="font-semibold text-gray-900">{{ $d['judul'] }}</p>
        <p class="text-sm mt-1 {{ $d['total'] ? 'text-gray-600' : 'text-amber-700' }}">
            {{ $d['total'] ? "{$d['total']} item, {$d['tampil']} tampil" : 'Belum diisi (tidak tampil di website)' }}
        </p>
    </a>
    @endforeach
</div>
@endsection
