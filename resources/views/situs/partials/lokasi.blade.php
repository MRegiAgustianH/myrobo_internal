@php
    $titik = $lokasi->filter->punyaKoordinat()->map(fn ($l) => [
        'nama' => $l->nama, 'alamat' => $l->alamat, 'lat' => $l->lat, 'lng' => $l->lng, 'maps' => $l->maps_url,
    ])->values();
    $propsPeta = ['titik' => $titik, 'labelMaps' => __('situs.bagian.buka_maps')];
@endphp
<section id="lokasi" class="bagian {{ $latar ?? 'bg-white' }}" aria-labelledby="judul-lokasi">
    <div class="wadah">
        @include('situs.partials.kepala-bagian', ['id' => 'judul-lokasi', 'judul' => __('situs.bagian.lokasi'), 'nomor' => null, 'sub' => null, 'tautan' => null])
        <div class="grid gap-8 {{ $titik->isNotEmpty() ? 'lg:grid-cols-[1.4fr_1fr]' : '' }}">
            @if($titik->isNotEmpty())
            {{-- peta dipasang di Tahap 9 (Leaflet + OpenStreetMap); daftar di sebelahnya selalu tersedia --}}
            <div data-pulau="peta" data-props='@json($propsPeta)'
                 class="relative z-0 min-h-[360px] kartu overflow-hidden"></div>
            @endif
            <ul class="grid gap-4 {{ $titik->isEmpty() ? 'sm:grid-cols-2 lg:grid-cols-3' : '' }}">
                @foreach($lokasi as $l)
                <li class="kartu p-5 md:p-6">
                    <h3 class="text-malam text-2xl font-extrabold tracking-tight">{{ $l->nama }}</h3>
                    @if($l->alamat)
                    <p class="mt-2 flex gap-2 text-redup">@include('situs.partials.ikon', ['nama' => 'pin', 'kelas' => 'w-5 h-5 shrink-0 mt-0.5']) <span>{{ $l->alamat }}</span></p>
                    @endif
                    @if($l->teks('jam_buka'))
                    <p class="mt-1 flex gap-2 text-redup">@include('situs.partials.ikon', ['nama' => 'jam', 'kelas' => 'w-5 h-5 shrink-0 mt-0.5']) <span>{{ $l->teks('jam_buka') }}</span></p>
                    @endif
                    @if($l->maps_url)
                    <a href="{{ $l->maps_url }}" target="_blank" rel="noopener" class="mt-3 tautan">{{ __('situs.bagian.buka_maps') }}</a>
                    @endif
                </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
