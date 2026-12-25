<section id="metode" class="bg-krem" aria-labelledby="judul-metode">
    <div class="wadah py-16 md:py-24">
        <h2 id="judul-metode" class="text-malam font-bold text-3xl md:text-5xl">{{ __('situs.bagian.metode') }}</h2>
        {{-- Alur berurutan; garis sirkuit menghubungkan langkah dan "tergambar" saat discroll (Tahap 9) --}}
        <ol class="mt-12 relative grid gap-10 md:grid-flow-col md:auto-cols-fr md:gap-8" data-gerak="alur">
            <span class="absolute left-[1.4rem] top-4 bottom-4 w-[2px] bg-sirkuit md:left-6 md:right-6 md:top-[1.4rem] md:bottom-auto md:w-auto md:h-[2px] origin-top md:origin-left" data-gerak-garis aria-hidden="true"></span>
            @foreach($metode as $m)
            <li class="relative pl-16 md:pl-0">
                <span class="absolute left-0 top-0 md:static flex items-center justify-center w-12 h-12 rounded-full bg-malam text-kuning font-judul font-bold text-xl border-4 border-krem" aria-hidden="true">{{ $loop->iteration }}</span>
                <span class="sr-only">{{ __('situs.bagian.langkah') }} {{ $loop->iteration }}:</span>
                <h3 class="md:mt-5 text-malam text-xl md:text-2xl font-semibold">{{ $m->teks('judul') }}</h3>
                @if($m->teks('deskripsi'))<p class="mt-2 text-redup">{{ $m->teks('deskripsi') }}</p>@endif
                @if($m->gambar)<img src="{{ Storage::url($m->gambar) }}" alt="" class="mt-4 w-full aspect-[4/3] object-cover rounded-kartu" loading="lazy">@endif
            </li>
            @endforeach
        </ol>
    </div>
</section>
