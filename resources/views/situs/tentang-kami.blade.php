@extends('situs.layout')
@section('judul', __('situs.halaman.tentang_judul'))
@section('deskripsi', \App\Models\Situs\Pengaturan::tampil('tentang'))

@section('isi')
@php
    use App\Models\Situs\Pengaturan;
    $waUrl = \App\Support\KontenSitus::waUrl();
    $email = Pengaturan::ambil('email');
    $alamat = Pengaturan::ambil('alamat');
    $banner = Vite::asset('resources/images/situs/banner-1920.webp');
    $bannerKecil = Vite::asset('resources/images/situs/banner-960.webp');
@endphp
@include('situs.partials.kepala-halaman', ['judul' => __('situs.halaman.tentang_judul'), 'sub' => Pengaturan::tampil('tentang')])

{{-- banner resmi terbelah tiga lalu menyatu saat digulir --}}
<section class="bg-kertas pt-8 pb-[clamp(90px,11vw,170px)]" aria-label="MyRobo School of Robotics">
    <div class="wadah">
        <div class="kartu p-3 md:p-7">
            <div class="potong" data-potong>
                @for($i = 0; $i < 3; $i++)
                <img src="{{ $banner }}" srcset="{{ $bannerKecil }} 960w, {{ $banner }} 1920w" sizes="(max-width: 760px) 100vw, 1200px" alt="{{ $i ? '' : 'MyRobo School of Robotics' }}" width="1920" height="960">
                @endfor
            </div>
        </div>
    </div>
</section>

@if($keunggulan->isNotEmpty())
    @include('situs.beranda.keunggulan', ['keunggulan' => $keunggulan])
@endif

@if($lokasi->isNotEmpty())
    @include('situs.partials.lokasi', ['lokasi' => $lokasi, 'latar' => 'bg-krem [--bayang:theme(colors.langit)]'])
@endif

@if($waUrl || $email || $alamat)
<section aria-labelledby="judul-kontak" class="bagian bg-white">
    <div class="wadah">
        @include('situs.partials.kepala-bagian', ['id' => 'judul-kontak', 'judul' => __('situs.halaman.kontak'), 'nomor' => null, 'sub' => $alamat, 'tautan' => null])
        <div class="flex flex-wrap gap-4 items-center">
            @if($waUrl)@include('situs.partials.tombol', ['url' => $waUrl, 'teks' => 'WhatsApp'])@endif
            @if($email)
            <a href="mailto:{{ $email }}" class="tombol-garis border-malam text-malam hover:bg-malam hover:text-white break-all">@include('situs.partials.ikon', ['nama' => 'email']) {{ $email }}</a>
            @endif
        </div>
    </div>
</section>
@endif
@endsection
