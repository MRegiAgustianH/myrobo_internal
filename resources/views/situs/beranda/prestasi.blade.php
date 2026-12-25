@php $utama = $prestasi->first(); $lain = $prestasi->slice(1); @endphp
<section id="prestasi" class="bg-malam text-white" aria-labelledby="judul-prestasi">
    <div class="wadah py-16 md:py-24">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="judul-prestasi" class="text-krem font-bold text-3xl md:text-5xl">{{ __('situs.bagian.prestasi') }}</h2>
            <a href="{{ situs_route('situs.kompetisi') }}" class="tombol-garis border-krem text-krem hover:bg-krem hover:text-malam">{{ __('situs.bagian.prestasi_semua') }}</a>
        </div>

        {{-- satu kompetisi utama seperti poster "Selamat & Sukses", sisanya kartu kecil --}}
        <article class="mt-10 grid gap-8 lg:grid-cols-2 items-start">
            <a href="{{ situs_route('situs.kompetisi.show', $utama) }}" class="block rounded-kartu overflow-hidden bg-langit aspect-[4/3]">
                @if($utama->sampul)
                <img src="{{ Storage::url($utama->sampul) }}" alt="{{ $utama->teks('nama') }}" class="w-full h-full object-cover" loading="lazy">
                @else
                <span class="flex h-full items-center justify-center p-8 font-judul font-bold text-4xl text-krem text-center">{{ $utama->teks('nama') }}</span>
                @endif
            </a>
            <div>
                <h3 class="text-krem text-2xl md:text-4xl font-semibold">
                    <a href="{{ situs_route('situs.kompetisi.show', $utama) }}" class="hover:underline underline-offset-4">{{ $utama->teks('nama') }}</a>
                </h3>
                <p class="mt-2 text-kabut">{{ collect([$utama->tanggal?->translatedFormat('j F Y'), $utama->lokasi])->filter()->implode(' · ') }}</p>
                @if($utama->juara->isNotEmpty())
                <ul class="mt-6 space-y-3">
                    @foreach($utama->juara->take(5) as $j)
                    <li class="flex flex-wrap items-center gap-3">
                        @if($j->peringkat)<span class="label-stiker">{{ $j->peringkat }}</span>@endif
                        <span class="font-semibold text-white">{{ $j->nama }}</span>
                        @if($j->teks('kategori'))<span class="text-kabut">{{ $j->teks('kategori') }}</span>@endif
                    </li>
                    @endforeach
                </ul>
                @elseif($utama->teks('deskripsi'))
                <p class="mt-6 text-white/95 text-lg">{{ \Illuminate\Support\Str::limit($utama->teks('deskripsi'), 240) }}</p>
                @endif
            </div>
        </article>

        @if($lain->isNotEmpty())
        <ul class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($lain as $k)
            <li>
                <a href="{{ situs_route('situs.kompetisi.show', $k) }}" class="flex gap-4 items-center rounded-kartu bg-white/5 border border-white/15 p-4 hover:border-kuning">
                    @if($k->sampul)<img src="{{ Storage::url($k->sampul) }}" alt="" class="w-20 h-20 object-cover rounded-tombol shrink-0" loading="lazy">@endif
                    <span>
                        <span class="block font-semibold text-krem">{{ $k->teks('nama') }}</span>
                        <span class="block text-sm text-kabut">{{ $k->tanggal?->translatedFormat('F Y') }}</span>
                    </span>
                </a>
            </li>
            @endforeach
        </ul>
        @endif
    </div>
</section>
