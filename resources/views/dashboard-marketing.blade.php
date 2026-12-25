@extends('layouts.app')

@section('header')
Dashboard Marketing
@endsection

@section('content')
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 max-w-2xl">
    <h2 class="text-lg font-semibold text-gray-900">Konten Website</h2>
    <p class="text-gray-700 mt-1">
        Isi website publik MyRobo (kursus, kompetisi, sekolah mitra, lokasi, FAQ) dikelola dari menu Konten Website.
        Perubahan langsung tampil di website.
    </p>
    <div class="flex flex-wrap gap-3 mt-4">
        <a href="{{ route('konten.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-gray-900 text-white hover:bg-gray-800">
            <i data-feather="edit-3" class="w-4 h-4"></i> Kelola Konten Website
        </a>
        <a href="{{ url('/') }}" target="_blank" rel="noopener"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 text-gray-800 hover:bg-gray-50">
            <i data-feather="external-link" class="w-4 h-4"></i> Buka website
        </a>
    </div>
</div>
@endsection
