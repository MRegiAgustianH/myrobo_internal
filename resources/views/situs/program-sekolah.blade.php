@extends('situs.layout')
@section('judul', __('situs.halaman.program_judul'))
@section('deskripsi', __('situs.halaman.program_sub'))

@section('isi')
@php $waUrl = \App\Support\KontenSitus::waUrl(); @endphp
@include('situs.partials.kepala-halaman', ['judul' => __('situs.halaman.program_judul'), 'sub' => __('situs.halaman.program_sub')])

@if($waUrl)
<div class="bg-kertas">
    <div class="wadah pt-4 pb-2">
        @include('situs.partials.tombol', ['url' => $waUrl, 'teks' => __('situs.halaman.program_cta')])
    </div>
</div>
@endif

@if($metode->isNotEmpty())
    @include('situs.beranda.metode', ['metode' => $metode])
@endif

@if($mitra->isNotEmpty())
<section aria-labelledby="judul-daftar-mitra" class="bagian bg-white di-putih">
    @include('situs.partials.ombak', ['warna' => '#fff'])
    <div class="wadah">
        @include('situs.partials.kepala-bagian', ['id' => 'judul-daftar-mitra', 'judul' => __('situs.bagian.mitra'), 'nomor' => null, 'sub' => null, 'tautan' => null])
        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($mitra as $s)
            <li class="kartu flex items-center gap-4 p-5 min-h-[112px]">
                @if($s->logo)<img src="{{ Storage::url($s->logo) }}" alt="" class="w-16 h-16 object-contain shrink-0" loading="lazy">@endif
                <div class="min-w-0">
                    <p class="font-extrabold tracking-tight text-lg text-malam break-words">{{ $s->nama }}</p>
                    <p class="text-redup">{{ collect([$s->teks('program'), $s->kota])->filter()->implode(' · ') }}</p>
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
