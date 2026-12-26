<section id="faq" class="bg-malam border-t-2 border-krem/20" aria-labelledby="judul-faq">
    <div class="wadah py-16 md:py-24 max-w-3xl">
        <h2 id="judul-faq" class="text-krem font-bold text-3xl md:text-5xl text-center">{{ __('situs.bagian.faq') }}</h2>
        <div class="mt-10 space-y-3">
            @foreach($faq as $f)
            <details class="group rounded-kartu bg-krem text-malam">
                <summary class="flex items-center justify-between gap-4 min-h-[56px] px-5 py-4 cursor-pointer list-none font-semibold text-lg [&::-webkit-details-marker]:hidden">
                    <span>{{ $f->teks('pertanyaan') }}</span>
                    <span class="shrink-0 w-8 h-8 flex items-center justify-center rounded-full bg-malam text-kuning text-xl leading-none transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <div class="px-5 pb-5 text-tinta whitespace-pre-line">{{ $f->teks('jawaban') }}</div>
            </details>
            @endforeach
        </div>
    </div>
</section>
