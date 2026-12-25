@php
    $dataKursus = $kursus->map(fn ($k) => [
        'slug' => $k->slug, 'nama' => $k->teks('nama'), 'usia' => $k->usia, 'deskripsi' => $k->teks('deskripsi'),
        'poin' => $k->daftarPoin(), 'gambar' => $k->gambar ? Storage::url($k->gambar) : null,
        'url' => situs_route('situs.kursus') . '#' . $k->slug,
    ])->values();
    $propsKursus = ['kursus' => $dataKursus, 'label' => ['pilih' => __('situs.bagian.pilih_level'), 'usia' => __('situs.bagian.usia'), 'materi' => __('situs.bagian.materi'), 'semua' => __('situs.bagian.kursus_semua')]];
@endphp
<section id="kursus" class="bg-malam text-white overflow-hidden" aria-labelledby="judul-kursus">
    <div class="wadah py-16 md:py-24">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 id="judul-kursus" class="text-krem font-bold text-3xl md:text-5xl">{{ __('situs.bagian.kursus') }}</h2>
                <p class="mt-3 text-kabut text-lg">{{ __('situs.bagian.kursus_sub') }}</p>
            </div>
            <a href="{{ situs_route('situs.kursus') }}" class="tombol-garis border-krem text-krem hover:bg-krem hover:text-malam">{{ __('situs.bagian.kursus_semua') }}</a>
        </div>

        {{-- Jalur naik: level berjenjang seperti anak tangga, dihubungkan garis sirkuit (DESIGN.md bagian 4).
             Tanpa JavaScript setiap level adalah tautan ke halaman kursus. --}}
        <div data-pulau="kursus" data-props='@json($propsKursus)'>
            <ol class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-{{ min($kursus->count(), 4) }} lg:items-end">
                @foreach($kursus as $k)
                <li class="lg:[margin-bottom:calc(var(--naik)*2.5rem)]" style="--naik: {{ $loop->index }}">
                    <a href="{{ situs_route('situs.kursus') }}#{{ $k->slug }}" class="block rounded-kartu bg-krem text-malam p-5 border-2 border-krem hover:border-kuning">
                        <span class="label-stiker">{{ __('situs.bagian.langkah') }} {{ $loop->iteration }}</span>
                        <span class="block mt-3 font-judul font-semibold text-2xl">{{ $k->teks('nama') }}</span>
                        @if($k->usia)<span class="block mt-1 text-redup">{{ __('situs.bagian.usia') }}: {{ $k->usia }}</span>@endif
                    </a>
                </li>
                @endforeach
            </ol>
            <div class="garis-sirkuit mt-6 hidden lg:block" aria-hidden="true"></div>
        </div>
    </div>
</section>
