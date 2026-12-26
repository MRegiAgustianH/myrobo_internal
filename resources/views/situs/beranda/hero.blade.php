@php
    use App\Models\Situs\Pengaturan;
    $judul = Pengaturan::teks('hero_judul', null, __('situs.hero.judul'));
    $sub = Pengaturan::teks('hero_sub', null, __('situs.hero.sub'));
    $cta = Pengaturan::teks('hero_cta', null, __('situs.cta.gratis'));
@endphp
{{-- gradasi vertikal: semua teks berada di atas malam yang rata, langit baru muncul di area adegan --}}
<section class="di-bawah-navbar relative overflow-hidden bg-gradient-to-b from-malam from-45% to-langit text-white" aria-labelledby="judul-hero">
    <div class="wadah relative text-center pt-8 md:pt-12">
        <h1 id="judul-hero" class="mx-auto text-krem font-bold leading-[1.04] text-[clamp(2.5rem,min(6vw,9.5vh),5.5rem)] text-balance break-words">{{ $judul }}</h1>
        <p class="mt-5 mx-auto text-lg md:text-xl text-white/95 max-w-2xl text-balance">{{ $sub }}</p>
        <div class="mt-7 flex flex-wrap justify-center gap-3">
            @if($waUrl)
            <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="tombol-stiker text-lg">
                @include('situs.partials.ikon', ['nama' => 'whatsapp', 'kelas' => 'w-6 h-6'])
                {{ $cta }}
            </a>
            @endif
            <a href="{{ situs_route('situs.kursus') }}" class="tombol-garis border-krem text-krem hover:bg-krem hover:text-malam">
                {{ __('situs.bagian.kursus_semua') }}
            </a>
        </div>
    </div>
    <div class="relative mt-6 h-[300px] sm:h-[380px] lg:h-[460px] [@media(min-width:1800px)_and_(min-height:1100px)]:h-[560px]">
        @include('situs.partials.adegan-kelas')
        <div data-pulau="hero" class="absolute bottom-0 left-1/2 -translate-x-1/2 h-[96%] aspect-[440/533]">
            <img src="{{ asset('images/situs/maskot.webp') }}" alt="{{ __('situs.hero.maskot') }}" width="440" height="533"
                 class="w-full h-full object-contain maskot-cadangan" fetchpriority="high">
        </div>
    </div>
</section>
