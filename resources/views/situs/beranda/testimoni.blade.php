<section id="testimoni" class="bg-white" aria-labelledby="judul-testimoni">
    <div class="wadah py-16 md:py-24">
        <h2 id="judul-testimoni" class="text-malam font-bold text-3xl md:text-5xl">{{ __('situs.bagian.testimoni') }}</h2>
        <div class="mt-10 grid gap-8 {{ $testimoni->count() > 1 ? 'lg:grid-cols-2' : 'max-w-3xl' }}">
            @foreach($testimoni as $t)
            <figure class="rounded-kartu bg-krem p-6 md:p-8">
                <blockquote class="font-judul text-malam text-xl md:text-2xl leading-snug">{{ $t->teks('isi') }}</blockquote>
                <figcaption class="mt-5 flex items-center gap-3">
                    @if($t->foto)<img src="{{ Storage::url($t->foto) }}" alt="" class="w-12 h-12 rounded-full object-cover" loading="lazy">@endif
                    <span>
                        <span class="block font-semibold text-malam">{{ $t->nama }}</span>
                        @if($t->teks('peran'))<span class="block text-sm text-redup">{{ $t->teks('peran') }}</span>@endif
                    </span>
                </figcaption>
            </figure>
            @endforeach
        </div>
    </div>
</section>
