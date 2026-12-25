@extends('situs.layout')
@section('judul', __('situs.halaman.kompetisi_judul'))
@section('deskripsi', __('situs.halaman.kompetisi_sub'))

@section('isi')
@include('situs.partials.kepala-halaman', ['judul' => __('situs.halaman.kompetisi_judul'), 'sub' => __('situs.halaman.kompetisi_sub')])

<div class="wadah py-12 md:py-20">
    @if($kompetisi->isEmpty())
    <p class="text-redup text-lg">{{ __('situs.halaman.kosong') }}</p>
    @else
    <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($kompetisi as $k)
        <li>
            <a href="{{ situs_route('situs.kompetisi.show', $k) }}" class="group block rounded-kartu overflow-hidden border-2 border-malam/10 hover:border-malam h-full">
                <div class="aspect-[4/3] bg-malam">
                    @if($k->sampul)
                    <img src="{{ Storage::url($k->sampul) }}" alt="" class="w-full h-full object-cover" loading="lazy">
                    @else
                    <span class="flex h-full items-center justify-center p-6 font-judul font-bold text-3xl text-krem text-center">{{ $k->teks('nama') }}</span>
                    @endif
                </div>
                <div class="p-5">
                    <h2 class="text-malam font-semibold text-xl group-hover:underline underline-offset-4">{{ $k->teks('nama') }}</h2>
                    <p class="mt-1 text-redup">{{ collect([$k->tanggal?->translatedFormat('j F Y'), $k->lokasi])->filter()->implode(' · ') }}</p>
                    @if($k->juara_count)<p class="mt-3"><span class="label-stiker">{{ __('situs.halaman.juara_jumlah', ['n' => $k->juara_count]) }}</span></p>@endif
                </div>
            </a>
        </li>
        @endforeach
    </ul>
    @endif
</div>
@endsection
