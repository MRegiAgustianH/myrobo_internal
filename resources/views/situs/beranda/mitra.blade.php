@php
    // Pita terdiri dari dua paruh yang sama supaya putarannya tidak terputus. Tiap paruh diisi minimal
    // 14 logo (lebih lebar dari layar besar), jadi mitra yang masih sedikit diulang.
    $ulang = (int) ceil(14 / $mitra->count());
    $durasi = $mitra->count() * $ulang * 4;   // detik; kecepatan sama berapa pun jumlah mitranya
@endphp
<section id="mitra" class="pita gelap py-6 md:py-8" aria-labelledby="judul-mitra">
    <div class="wadah flex flex-wrap items-center justify-between gap-x-6 pb-4">
        <h2 id="judul-mitra" class="text-xl md:text-2xl font-extrabold tracking-tight">{!! preg_replace('/\*(.+?)\*/', '<em class="miring">$1</em>', e(__('situs.bagian.mitra'))) !!}</h2>
        <a href="{{ situs_route('situs.program-sekolah') }}" class="tautan">{{ __('situs.bagian.mitra_semua') }}</a>
    </div>
    {{-- logo berjalan pelan ke kiri; berhenti saat disorot; diam dan bisa digeser saat reduced-motion --}}
    <div class="pita-berjalan">
        <div class="pita-isi flex w-max" style="animation-duration: {{ $durasi }}s">
            @for($i = 0; $i < $ulang * 2; $i++)
            <ul class="flex gap-4 shrink-0 pr-4 {{ $i ? 'pita-salinan' : '' }}" @if($i) aria-hidden="true" @endif>
                @foreach($mitra as $s)
                <li class="flex items-center gap-3 h-[72px] px-5 rounded-[14px] bg-white">
                    @if($s->logo)
                    <img src="{{ Storage::url($s->logo) }}" alt="{{ $i ? '' : $s->nama }}" class="h-12 w-auto max-w-[140px] object-contain">
                    @endif
                    <span class="{{ $s->logo ? 'sr-only md:not-sr-only' : '' }} font-bold text-malam whitespace-nowrap">{{ $s->nama }}</span>
                </li>
                @endforeach
            </ul>
            @endfor
        </div>
    </div>
</section>
