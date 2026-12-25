@extends('situs.layout')
@section('judul', __('situs.halaman.kursus_judul'))
@section('deskripsi', __('situs.halaman.kursus_sub'))

@section('isi')
@php $waUrl = \App\Support\KontenSitus::waUrl(); @endphp
@include('situs.partials.kepala-halaman', ['judul' => __('situs.halaman.kursus_judul'), 'sub' => __('situs.halaman.kursus_sub')])

<div class="wadah py-12 md:py-20">
    @forelse($kursus as $k)
    <article id="{{ $k->slug }}" class="scroll-mt-28 grid gap-8 md:grid-cols-2 items-center py-10 {{ $loop->first ? '' : 'border-t-2 border-malam/10' }}">
        <div class="{{ $loop->even ? 'md:order-2' : '' }}">
            <span class="label-stiker">{{ __('situs.bagian.langkah') }} {{ $loop->iteration }}</span>
            <h2 class="mt-4 text-malam font-bold text-3xl md:text-4xl">{{ $k->teks('nama') }}</h2>
            @if($k->usia)<p class="mt-2 text-redup font-medium">{{ __('situs.bagian.usia') }}: {{ $k->usia }}</p>@endif
            @if($k->teks('deskripsi'))<p class="mt-4 text-lg text-tinta whitespace-pre-line">{{ $k->teks('deskripsi') }}</p>@endif
            @if($k->daftarPoin())
            <h3 class="mt-6 text-malam font-semibold text-xl">{{ __('situs.bagian.materi') }}</h3>
            <ul class="mt-3 space-y-2">
                @foreach($k->daftarPoin() as $poin)
                <li class="flex gap-3"><span class="mt-2.5 w-2 h-2 rounded-full bg-sirkuit shrink-0" aria-hidden="true"></span><span>{{ $poin }}</span></li>
                @endforeach
            </ul>
            @endif
        </div>
        @if($k->gambar)
        <img src="{{ Storage::url($k->gambar) }}" alt="{{ $k->teks('nama') }}" class="w-full aspect-[4/3] object-cover rounded-kartu {{ $loop->even ? 'md:order-1' : '' }}" loading="lazy">
        @endif
    </article>
    @empty
    <p class="text-redup text-lg">{{ __('situs.halaman.kosong') }}</p>
    @endforelse
</div>

@includeWhen($waUrl, 'situs.partials.cta', ['waUrl' => $waUrl])
@endsection
