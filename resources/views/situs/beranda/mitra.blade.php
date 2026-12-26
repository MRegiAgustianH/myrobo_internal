@php
    // Pita terdiri dari dua paruh yang sama supaya putarannya tidak terputus. Tiap paruh diisi minimal
    // 14 logo (lebih lebar dari layar besar), jadi mitra yang masih sedikit diulang.
    $ulang = (int) ceil(14 / $mitra->count());
    $durasi = $mitra->count() * $ulang * 4;   // detik; kecepatan sama berapa pun jumlah mitranya
@endphp
<section id="mitra" class="bg-white" aria-labelledby="judul-mitra">
    <div class="wadah py-16 md:py-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="judul-mitra" class="text-malam font-bold text-3xl md:text-5xl">{{ __('situs.bagian.mitra') }}</h2>
            <a href="{{ situs_route('situs.program-sekolah') }}" class="tombol-garis border-malam text-malam hover:bg-malam hover:text-white">{{ __('situs.bagian.mitra_semua') }}</a>
        </div>
    </div>
    {{-- logo berjalan pelan ke kiri; berhenti saat disorot; diam dan bisa digeser saat reduced-motion --}}
    <div class="pita-berjalan pb-16 md:pb-20">
        <div class="pita-isi flex w-max" style="animation-duration: {{ $durasi }}s">
            @for($i = 0; $i < $ulang * 2; $i++)
            <ul class="flex gap-4 md:gap-6 shrink-0 pr-4 md:pr-6 {{ $i ? 'pita-salinan' : '' }}" @if($i) aria-hidden="true" @endif>
                @foreach($mitra as $s)
                <li class="flex items-center gap-3 h-24 px-5 rounded-kartu border-2 border-malam/10 bg-white">
                    @if($s->logo)
                    <img src="{{ Storage::url($s->logo) }}" alt="{{ $i ? '' : $s->nama }}" class="h-14 w-auto max-w-[140px] object-contain">
                    @endif
                    <span class="{{ $s->logo ? 'sr-only md:not-sr-only' : '' }} font-semibold text-malam whitespace-nowrap">{{ $s->nama }}</span>
                </li>
                @endforeach
            </ul>
            @endfor
        </div>
    </div>
</section>
