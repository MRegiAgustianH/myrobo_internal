@extends('situs.layout')
@section('judul', __('situs.halaman.tentang_judul'))
@section('deskripsi', __('situs.halaman.tentang_sub'))

@section('isi')
@php
    use App\Models\Situs\Pengaturan;
    $waUrl = \App\Support\KontenSitus::waUrl();
    $email = Pengaturan::ambil('email');
    $alamat = Pengaturan::ambil('alamat');
@endphp
@include('situs.partials.kepala-halaman', ['judul' => __('situs.halaman.tentang_judul'), 'sub' => __('situs.halaman.tentang_sub')])

@if($keunggulan->isNotEmpty())
    @include('situs.beranda.keunggulan', ['keunggulan' => $keunggulan])
@endif

@if($lokasi->isNotEmpty())
    @include('situs.partials.lokasi', ['lokasi' => $lokasi, 'latar' => 'bg-krem'])
@endif

@if($waUrl || $email || $alamat)
<section aria-labelledby="judul-kontak" class="bg-white">
    <div class="wadah py-16 md:py-20">
        <h2 id="judul-kontak" class="text-malam font-bold text-3xl md:text-5xl">{{ __('situs.halaman.kontak') }}</h2>
        <div class="mt-8 flex flex-wrap gap-4 items-center">
            @if($waUrl)
            <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="tombol-stiker">@include('situs.partials.ikon', ['nama' => 'whatsapp']) WhatsApp</a>
            @endif
            @if($email)
            <a href="mailto:{{ $email }}" class="tombol-garis border-malam text-malam hover:bg-malam hover:text-white">@include('situs.partials.ikon', ['nama' => 'email']) {{ $email }}</a>
            @endif
        </div>
        @if($alamat)<p class="mt-6 text-redup whitespace-pre-line max-w-xl">{{ $alamat }}</p>@endif
    </div>
</section>
@endif
@endsection
