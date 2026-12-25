<section id="belajar" class="bg-white" aria-labelledby="judul-belajar">
    <div class="wadah py-16 md:py-24">
        <h2 id="judul-belajar" class="text-malam font-bold text-3xl md:text-5xl max-w-3xl">{{ __('situs.bagian.belajar') }}</h2>
        {{-- HP: digeser horizontal. Desktop: posisi naik-turun bergantian (DESIGN.md bagian 5) --}}
        <ul class="mt-10 -mx-5 px-5 flex gap-4 overflow-x-auto snap-x snap-mandatory pb-4 md:mx-0 md:px-0 md:grid md:grid-cols-{{ min($belajar->count(), 4) }} md:gap-6 md:overflow-visible">
            @foreach($belajar as $m)
            <li class="snap-start shrink-0 w-[75%] sm:w-[45%] md:w-auto {{ $loop->even ? 'md:mt-12' : '' }}">
                @if($m->gambar)
                <img src="{{ Storage::url($m->gambar) }}" alt="" class="w-full aspect-[4/5] object-cover rounded-kartu" loading="lazy">
                @else
                <div class="w-full aspect-[4/5] rounded-kartu bg-krem flex items-end p-5" aria-hidden="true">
                    <span class="font-judul font-bold text-6xl text-redup">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                </div>
                @endif
                <h3 class="mt-4 text-malam text-xl font-semibold">{{ $m->teks('judul') }}</h3>
                @if($m->teks('deskripsi'))<p class="mt-1 text-redup">{{ $m->teks('deskripsi') }}</p>@endif
            </li>
            @endforeach
        </ul>
    </div>
</section>
