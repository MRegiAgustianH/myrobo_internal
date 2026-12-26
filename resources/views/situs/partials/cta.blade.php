<section class="bg-malam overflow-hidden" aria-labelledby="judul-cta">
    <div class="wadah grid md:grid-cols-[1.15fr_1fr] items-center gap-10 pt-16 md:pt-0">
        <div class="md:py-24">
            <h2 id="judul-cta" class="text-krem font-bold text-4xl md:text-6xl leading-[1.05] text-balance">{{ __('situs.cta.judul') }}</h2>
            <p class="mt-5 text-white/95 text-lg max-w-xl">{{ __('situs.cta.teks') }}</p>
            <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="tombol-stiker text-lg mt-8">
                @include('situs.partials.ikon', ['nama' => 'whatsapp', 'kelas' => 'w-6 h-6'])
                {{ __('situs.cta.gratis') }}
            </a>
        </div>
        {{-- lingkaran dan maskot sengaja terpotong tepi bawah pita --}}
        <div class="relative self-end mx-auto w-full max-w-[280px] md:max-w-[420px] h-[270px] md:h-[400px]" aria-hidden="true">
            <div class="absolute inset-x-0 top-6 aspect-square rounded-full bg-langit"></div>
            <img src="{{ asset('images/situs/maskot.webp') }}" alt="" width="440" height="533" loading="lazy"
                 class="absolute top-0 left-1/2 -translate-x-1/2 w-[86%] max-w-none h-auto">
        </div>
    </div>
</section>
