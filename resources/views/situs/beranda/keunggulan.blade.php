@php $utama = $keunggulan->first(); $lain = $keunggulan->slice(1); @endphp
<section id="keunggulan" class="bg-white" aria-labelledby="judul-keunggulan">
    <div class="wadah py-16 md:py-24">
        <h2 id="judul-keunggulan" class="text-malam font-bold text-3xl md:text-5xl max-w-2xl">{{ __('situs.bagian.keunggulan') }}</h2>
        <div class="mt-10 grid gap-10 lg:grid-cols-[1.2fr_1fr] items-start">
            {{-- keunggulan pertama ditonjolkan dengan foto kegiatan (DESIGN.md: komposisi asimetris) --}}
            <article class="rounded-kartu overflow-hidden bg-malam text-white">
                @if($utama->gambar)
                <img src="{{ Storage::url($utama->gambar) }}" alt="" class="w-full aspect-[16/10] object-cover" loading="lazy">
                @endif
                <div class="p-6 md:p-8">
                    <h3 class="text-krem text-2xl md:text-3xl font-semibold">{{ $utama->teks('judul') }}</h3>
                    @if($utama->teks('deskripsi'))<p class="mt-3 text-white/95 text-lg">{{ $utama->teks('deskripsi') }}</p>@endif
                </div>
            </article>
            @if($lain->isNotEmpty())
            <ol class="space-y-6">
                @foreach($lain as $k)
                <li class="flex gap-4">
                    <span class="font-judul font-bold text-3xl text-malam w-10 shrink-0 tabular-nums" aria-hidden="true">{{ str_pad($loop->iteration + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <div class="border-t-2 border-malam/15 pt-3 flex-1">
                        <h3 class="text-malam text-xl font-semibold">{{ $k->teks('judul') }}</h3>
                        @if($k->teks('deskripsi'))<p class="mt-1 text-redup">{{ $k->teks('deskripsi') }}</p>@endif
                    </div>
                </li>
                @endforeach
            </ol>
            @endif
        </div>
    </div>
</section>
