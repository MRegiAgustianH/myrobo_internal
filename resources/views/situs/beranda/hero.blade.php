@php
    use App\Models\Situs\Pengaturan;
    $judul = Pengaturan::teks('hero_judul', null, __('situs.hero.judul'));
    $sub = Pengaturan::teks('hero_sub', null, __('situs.hero.sub'));
    $cta = Pengaturan::teks('hero_cta', null, __('situs.cta.gratis'));
@endphp
<section class="relative overflow-hidden bg-gradient-to-br from-malam from-40% to-langit text-white" aria-labelledby="judul-hero">
    {{-- motif sirkuit dari banner resmi, hanya di sudut --}}
    <svg class="absolute -left-10 top-6 w-72 text-sirkuit/50 hidden sm:block" viewBox="0 0 300 160" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M0 40h90l30 30h90l30-30h60"/><path d="M0 100h60l30 30h120"/>
        <circle cx="90" cy="40" r="5" fill="currentColor"/><circle cx="210" cy="70" r="5" fill="currentColor"/><circle cx="210" cy="130" r="5" fill="currentColor"/>
    </svg>
    <div class="wadah relative grid md:grid-cols-[1.15fr_1fr] items-center gap-6 md:gap-10 pt-8 pb-14 md:py-20">
        <div class="order-2 md:order-1">
            <h1 id="judul-hero" class="text-krem font-bold leading-[1.05] text-[2.5rem] sm:text-5xl lg:text-[4.5rem] text-balance">{{ $judul }}</h1>
            <p class="mt-5 text-lg md:text-xl text-white/95 max-w-xl">{{ $sub }}</p>
            <div class="mt-8 flex flex-wrap gap-3">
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
        <div class="order-1 md:order-2 flex justify-center">
            <div data-pulau="hero" class="relative w-56 sm:w-72 md:w-full max-w-md aspect-[440/533]">
                <img src="{{ asset('images/situs/maskot.webp') }}" alt="{{ __('situs.hero.maskot') }}" width="440" height="533"
                     class="w-full h-auto maskot-cadangan" fetchpriority="high">
            </div>
        </div>
    </div>
</section>
