@php
    $titik = $lokasi->filter->punyaKoordinat()->map(fn ($l) => [
        'nama' => $l->nama, 'alamat' => $l->alamat, 'lat' => $l->lat, 'lng' => $l->lng, 'maps' => $l->maps_url,
    ])->values();
    $propsPeta = ['titik' => $titik, 'labelMaps' => __('situs.bagian.buka_maps')];
@endphp
<section id="lokasi" class="{{ $latar ?? 'bg-white' }}" aria-labelledby="judul-lokasi">
    <div class="wadah py-16 md:py-24">
        <h2 id="judul-lokasi" class="text-malam font-bold text-3xl md:text-5xl">{{ __('situs.bagian.lokasi') }}</h2>
        <div class="mt-10 grid gap-8 {{ $titik->isNotEmpty() ? 'lg:grid-cols-[1.4fr_1fr]' : '' }}">
            @if($titik->isNotEmpty())
            {{-- peta dipasang di Tahap 9 (Leaflet + OpenStreetMap); daftar di sebelahnya selalu tersedia --}}
            <div data-pulau="peta" data-props='@json($propsPeta)'
                 class="min-h-[320px] rounded-kartu overflow-hidden border-2 border-malam/15 bg-white"></div>
            @endif
            <ul class="grid gap-4 {{ $titik->isEmpty() ? 'sm:grid-cols-2 lg:grid-cols-3' : '' }}">
                @foreach($lokasi as $l)
                <li class="rounded-kartu bg-white border-2 border-malam/10 p-5">
                    <h3 class="text-malam text-xl font-semibold">{{ $l->nama }}</h3>
                    @if($l->alamat)
                    <p class="mt-2 flex gap-2 text-redup">@include('situs.partials.ikon', ['nama' => 'pin', 'kelas' => 'w-5 h-5 shrink-0 mt-0.5']) <span>{{ $l->alamat }}</span></p>
                    @endif
                    @if($l->teks('jam_buka'))
                    <p class="mt-1 flex gap-2 text-redup">@include('situs.partials.ikon', ['nama' => 'jam', 'kelas' => 'w-5 h-5 shrink-0 mt-0.5']) <span>{{ $l->teks('jam_buka') }}</span></p>
                    @endif
                    @if($l->maps_url)
                    <a href="{{ $l->maps_url }}" target="_blank" rel="noopener" class="mt-3 inline-flex items-center min-h-[44px] font-semibold text-malam underline underline-offset-4">{{ __('situs.bagian.buka_maps') }}</a>
                    @endif
                </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
