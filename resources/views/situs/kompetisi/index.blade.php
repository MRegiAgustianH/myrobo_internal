@extends('situs.layout')
@section('judul', __('situs.halaman.kompetisi_judul'))
@section('deskripsi', __('situs.halaman.kompetisi_sub'))

@section('isi')
@include('situs.partials.kepala-halaman', ['judul' => __('situs.halaman.kompetisi_judul'), 'sub' => __('situs.halaman.kompetisi_sub')])

<section class="bg-kertas pt-10 md:pt-16 pb-24 md:pb-32" aria-label="{{ __('situs.menu.kompetisi') }}">
    <div class="wadah">
    @if($kompetisi->isEmpty())
    <p class="text-redup text-lg">{{ __('situs.halaman.kosong') }}</p>
    @else
    {{-- linimasa: terbaru lebih dulu --}}
    <ol class="linimasa">
        @foreach($kompetisi as $k)
        <li class="linimasa__item">
            <a href="{{ situs_route('situs.kompetisi.show', $k) }}" class="linimasa__kartu kartu group">
                <div class="aspect-[4/3] overflow-hidden border-b-2 border-malam">
                    @if($k->sampul)
                    <img src="{{ Storage::url($k->sampul) }}" alt="" class="w-full h-full object-cover" loading="lazy">
                    @else
                    @include('situs.partials.ganti-foto', ['i' => $loop->index])
                    @endif
                </div>
                <div class="flex-1 p-5">
                    @if($k->tanggal)<p class="linimasa__tahun">{{ $k->tanggal->format('Y') }}</p>@endif
                    <h2 class="mt-3 text-malam font-extrabold tracking-tight text-xl leading-snug break-words group-hover:underline underline-offset-4">{{ $k->teks('nama') }}</h2>
                    <p class="mt-2 text-redup">{{ collect([$k->tanggal?->translatedFormat('j F Y'), $k->lokasi])->filter()->implode(' · ') }}</p>
                    @if($k->juara_count)<p class="mt-4"><span class="label-stiker">{{ __('situs.halaman.juara_jumlah', ['n' => $k->juara_count]) }}</span></p>@endif
                </div>
            </a>
        </li>
        @endforeach
    </ol>
    @endif
    </div>
</section>
@endsection
