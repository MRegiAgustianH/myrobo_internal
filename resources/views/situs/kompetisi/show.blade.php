@extends('situs.layout')
@section('judul', $k->teks('nama'))
@section('deskripsi', \Illuminate\Support\Str::limit((string) $k->teks('deskripsi'), 160) ?: __('situs.halaman.kompetisi_sub'))

@section('isi')
@include('situs.partials.kepala-halaman', [
    'judul' => $k->teks('nama'),
    'sub' => collect([$k->tanggal?->translatedFormat('j F Y'), $k->lokasi])->filter()->implode(' · ') ?: null,
    'kembali' => [situs_route('situs.kompetisi'), __('situs.halaman.kembali_kompetisi')],
])

<div class="wadah py-12 md:py-20 grid gap-12 lg:grid-cols-[1.4fr_1fr] items-start">
    <div>
        @if($k->sampul)
        <img src="{{ Storage::url($k->sampul) }}" alt="{{ $k->teks('nama') }}" class="w-full rounded-kartu rasio-saat-memuat" loading="lazy">
        @endif
        @if($k->teks('deskripsi'))
        <p class="mt-8 text-lg text-tinta whitespace-pre-line">{{ $k->teks('deskripsi') }}</p>
        @endif
    </div>

    @if($k->juara->isNotEmpty())
    <section aria-labelledby="judul-juara" class="rounded-kartu bg-krem p-6 md:p-8">
        <h2 id="judul-juara" class="text-malam font-bold text-2xl md:text-3xl">{{ __('situs.halaman.juara') }}</h2>
        <ul class="mt-6 space-y-5">
            @foreach($k->juara as $j)
            <li class="flex items-center gap-4">
                @if($j->foto)<img src="{{ Storage::url($j->foto) }}" alt="" class="w-16 h-16 rounded-tombol object-cover shrink-0" loading="lazy">@endif
                <div>
                    @if($j->peringkat)<span class="label-stiker">{{ $j->peringkat }}</span>@endif
                    <p class="mt-1 font-semibold text-malam text-lg">{{ $j->nama }}</p>
                    @if($j->teks('kategori'))<p class="text-redup">{{ $j->teks('kategori') }}</p>@endif
                </div>
            </li>
            @endforeach
        </ul>
    </section>
    @endif
</div>

@if($k->foto->isNotEmpty())
@php
    $propsGaleri = [
        'foto' => $k->foto->map(fn ($f) => ['src' => Storage::url($f->path), 'alt' => $f->teks('keterangan') ?? $k->teks('nama')])->values(),
        'label' => __('situs.galeri'),
    ];
@endphp
<section aria-labelledby="judul-galeri" class="bg-malam">
    <div class="wadah py-12 md:py-20">
        <h2 id="judul-galeri" class="text-krem font-bold text-2xl md:text-4xl">{{ __('situs.halaman.galeri') }}</h2>
        {{-- lightbox dipasang di Tahap 9; tanpa JavaScript setiap foto membuka file aslinya --}}
        <ul class="mt-8 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3" data-pulau="galeri"
            data-props='@json($propsGaleri)'>
            @foreach($k->foto as $f)
            <li>
                <a href="{{ Storage::url($f->path) }}" class="block rounded-tombol overflow-hidden" aria-label="{{ __('situs.galeri.buka', ['n' => $loop->iteration]) }}">
                    <img src="{{ Storage::url($f->path) }}" alt="{{ $f->teks('keterangan') ?? '' }}" class="w-full aspect-square object-cover" loading="lazy">
                </a>
            </li>
            @endforeach
        </ul>
    </div>
</section>
@endif
@endsection
