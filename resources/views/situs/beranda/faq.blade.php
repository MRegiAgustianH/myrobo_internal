<section id="faq" class="bagian bg-malam gelap" aria-labelledby="judul-faq">
    <div class="wadah grid gap-x-16 lg:grid-cols-[1fr_1.35fr] items-start">
        @include('situs.partials.kepala-bagian', ['id' => 'judul-faq', 'judul' => __('situs.bagian.faq'), 'nomor' => null, 'sub' => null, 'tautan' => null])
        <div class="space-y-4">
            @foreach($faq as $f)
            <details class="group terang rounded-[16px] bg-white text-malam open:bg-krem">
                <summary class="flex items-center justify-between gap-4 min-h-[64px] px-5 md:px-6 py-4 cursor-pointer list-none font-bold text-lg [&::-webkit-details-marker]:hidden">
                    <span>{{ $f->teks('pertanyaan') }}</span>
                    <span class="shrink-0 w-9 h-9 grid place-items-center rounded-full bg-malam text-white text-xl leading-none transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <div class="px-5 md:px-6 pb-6 text-tinta whitespace-pre-line">{{ $f->teks('jawaban') }}</div>
            </details>
            @endforeach
        </div>
    </div>
</section>
