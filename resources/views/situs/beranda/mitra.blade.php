@php $berjalan = $mitra->count() > 4; @endphp
<section id="mitra" class="bg-white" aria-labelledby="judul-mitra">
    <div class="wadah py-16 md:py-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="judul-mitra" class="text-malam font-bold text-3xl md:text-5xl">{{ __('situs.bagian.mitra') }}</h2>
            <a href="{{ situs_route('situs.program-sekolah') }}" class="tombol-garis border-malam text-malam hover:bg-malam hover:text-white">{{ __('situs.bagian.mitra_semua') }}</a>
        </div>
    </div>
    {{-- logo berjalan pelan bila lebih dari 4; berhenti saat disorot, difokus, atau reduced-motion --}}
    <div class="{{ $berjalan ? 'pita-berjalan' : '' }} overflow-hidden pb-16 md:pb-20">
        <div class="flex {{ $berjalan ? 'pita-isi w-max' : 'wadah gap-4 md:gap-6 flex-wrap' }}">
            @foreach($berjalan ? [false, true] : [false] as $salinan)
            <ul class="flex gap-4 md:gap-6 shrink-0 {{ $berjalan ? 'pr-4 md:pr-6' : 'flex-wrap' }}" @if($salinan) aria-hidden="true" @endif>
                @foreach($mitra as $s)
                <li class="flex items-center gap-3 h-24 px-5 rounded-kartu border-2 border-malam/10 bg-white">
                    @if($s->logo)
                    <img src="{{ Storage::url($s->logo) }}" alt="{{ $salinan ? '' : $s->nama }}" class="h-14 w-auto max-w-[140px] object-contain" loading="lazy">
                    @endif
                    <span class="{{ $s->logo ? 'sr-only md:not-sr-only' : '' }} font-semibold text-malam whitespace-nowrap">{{ $s->nama }}</span>
                </li>
                @endforeach
            </ul>
            @endforeach
        </div>
    </div>
</section>
