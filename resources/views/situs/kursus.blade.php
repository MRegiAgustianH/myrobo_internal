@extends('situs.layout')
@section('judul', __('situs.halaman.kursus_judul'))
@section('deskripsi', __('situs.halaman.kursus_sub'))

@section('isi')
@php $waUrl = \App\Support\KontenSitus::waUrl(); @endphp
@include('situs.partials.kepala-halaman', ['judul' => __('situs.halaman.kursus_judul'), 'sub' => __('situs.halaman.kursus_sub')])

<section class="bg-kertas pt-10 md:pt-16 pb-[clamp(110px,12vw,190px)]" aria-label="{{ __('situs.bagian.topik.kursus') }}">
    <div class="wadah">
        @if($kursus->isEmpty())
        <p class="text-redup text-lg">{{ __('situs.halaman.kosong') }}</p>
        @else
        <ol class="grid gap-8 md:gap-12">
            @foreach($kursus as $k)
            <li id="{{ $k->slug }}" class="scroll-mt-28">
                <article class="berkas berkas--{{ $loop->index % 4 }} {{ $loop->index % 4 > 1 ? 'gelap' : '' }}">
                    <div class="berkas__sisi" aria-hidden="true">
                        <span class="berkas__no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="berkas__kode">{{ __('situs.bagian.level') }} {{ $loop->iteration }}</span>
                    </div>
                    <div class="berkas__isi">
                        <div class="min-w-0">
                            @if($k->usia)<p class="mb-4"><span class="label-stiker">{{ __('situs.bagian.usia') }} {{ $k->usia }}</span></p>@endif
                            <h2 class="font-extrabold tracking-[-0.035em] leading-[1.06] text-3xl md:text-[2.6rem] break-words">{{ $k->teks('nama') }}</h2>
                            @if($k->teks('deskripsi'))<p class="mt-4 text-lg whitespace-pre-line">{{ $k->teks('deskripsi') }}</p>@endif
                            @if($k->daftarPoin())
                            <h3 class="mt-7 pt-5 border-t-2 border-dashed border-current/30 font-bold text-lg">{{ __('situs.bagian.materi') }}</h3>
                            <ul class="mt-3 space-y-2">
                                @foreach($k->daftarPoin() as $poin)
                                <li class="flex gap-3"><span class="mt-2.5 w-2 h-2 bg-current shrink-0" aria-hidden="true"></span><span>{{ $poin }}</span></li>
                                @endforeach
                            </ul>
                            @endif
                        </div>
                        <div class="berkas__foto">
                            @if($k->gambar)<img src="{{ Storage::url($k->gambar) }}" alt="{{ $k->teks('nama') }}" loading="lazy">
                            @else @include('situs.partials.ganti-foto', ['i' => $loop->index]) @endif
                        </div>
                    </div>
                </article>
            </li>
            @endforeach
        </ol>
        @endif
    </div>
</section>

@includeWhen($waUrl, 'situs.partials.cta', ['waUrl' => $waUrl])
@endsection
