@extends('situs.layout')
@section('judul', __('situs.halaman.program_judul'))
@section('deskripsi', __('situs.halaman.program_sub'))

@section('isi')
@php $waUrl = \App\Support\KontenSitus::waUrl(); @endphp
@include('situs.partials.kepala-halaman', ['judul' => __('situs.halaman.program_judul'), 'sub' => __('situs.halaman.program_sub')])

@if($waUrl)
<div class="wadah pt-10">
    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="tombol-stiker">
        @include('situs.partials.ikon', ['nama' => 'whatsapp']) {{ __('situs.halaman.program_cta') }}
    </a>
</div>
@endif

@if($metode->isNotEmpty())
    @include('situs.beranda.metode', ['metode' => $metode])
@endif

@if($mitra->isNotEmpty())
<section aria-labelledby="judul-daftar-mitra" class="bg-white">
    <div class="wadah py-16 md:py-24">
        <h2 id="judul-daftar-mitra" class="text-malam font-bold text-3xl md:text-5xl">{{ __('situs.bagian.mitra') }}</h2>
        <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($mitra as $s)
            <li class="flex items-center gap-4 rounded-kartu border-2 border-malam/10 p-4">
                @if($s->logo)<img src="{{ Storage::url($s->logo) }}" alt="" class="w-16 h-16 object-contain shrink-0" loading="lazy">@endif
                <div>
                    <p class="font-semibold text-malam">{{ $s->nama }}</p>
                    <p class="text-sm text-redup">{{ collect([$s->teks('program'), $s->kota])->filter()->implode(' · ') }}</p>
                </div>
            </li>
            @endforeach
        </ul>
    </div>
</section>
@endif

@if($metode->isEmpty() && $mitra->isEmpty())
<div class="wadah py-12"><p class="text-redup text-lg">{{ __('situs.halaman.kosong') }}</p></div>
@endif
@endsection
