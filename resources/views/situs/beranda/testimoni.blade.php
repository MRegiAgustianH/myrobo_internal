<section id="testimoni" class="bagian bg-white di-putih" aria-labelledby="judul-testimoni">
    <div class="wadah">
        @include('situs.partials.kepala-bagian', ['id' => 'judul-testimoni', 'judul' => __('situs.bagian.testimoni'), 'nomor' => null, 'sub' => null, 'tautan' => null])
        <div class="grid gap-8 {{ $testimoni->count() > 1 ? 'lg:grid-cols-2' : 'max-w-4xl' }}">
            @foreach($testimoni as $t)
            <figure class="kartu flex flex-col justify-between gap-7 p-6 md:p-10">
                <blockquote class="font-bold tracking-[-0.025em] text-malam text-[clamp(1.3rem,2.1vw,2rem)] leading-snug break-words">{{ $t->teks('isi') }}</blockquote>
                <figcaption class="flex items-center gap-3 pt-5 border-t-2 border-dashed border-malam/25">
                    @if($t->foto)<img src="{{ Storage::url($t->foto) }}" alt="" class="w-14 h-14 rounded-full object-cover" loading="lazy">@endif
                    <span>
                        <span class="block font-bold text-malam">{{ $t->nama }}</span>
                        @if($t->teks('peran'))<span class="block text-redup">{{ $t->teks('peran') }}</span>@endif
                    </span>
                </figcaption>
            </figure>
            @endforeach
        </div>
    </div>
</section>
