<section class="bg-krem border-t-2 border-malam/10" aria-labelledby="judul-cta">
    <div class="wadah py-16 md:py-20 text-center">
        <h2 id="judul-cta" class="text-malam font-bold text-3xl md:text-5xl">{{ __('situs.cta.judul') }}</h2>
        <p class="mt-4 text-redup text-lg max-w-2xl mx-auto">{{ __('situs.cta.teks') }}</p>
        <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="tombol-stiker text-lg mt-8">
            @include('situs.partials.ikon', ['nama' => 'whatsapp', 'kelas' => 'w-6 h-6'])
            {{ __('situs.cta.gratis') }}
        </a>
    </div>
</section>
