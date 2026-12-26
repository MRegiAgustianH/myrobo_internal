@php
    // Papan sirkuit: materi disusun melingkar di sekitar maskot. Posisi dihitung dari jumlah isinya.
    $n = $belajar->count();
    $simpul = $belajar->values()->map(function ($m, $i) use ($n) {
        $sudut = deg2rad(($n === 2 ? 180 : -130) + $i * 360 / $n);
        return [round(280 + 212 * cos($sudut)), round(235 + 172 * sin($sudut))];
    });
@endphp
<section id="belajar" class="bagian bg-kertas" aria-labelledby="judul-belajar">
    <div class="wadah pilih" data-pilih>
        <div>
            @include('situs.partials.kepala-bagian', ['id' => 'judul-belajar', 'judul' => __('situs.bagian.belajar'), 'topik' => __('situs.bagian.topik.belajar'), 'nomor' => $nomorBab['belajar'] ?? null, 'sub' => null, 'tautan' => null])
            <ul class="pilih__daftar" aria-label="{{ __('situs.bagian.pilih_materi') }}">
                @foreach($belajar as $m)
                <li>
                    <button type="button" class="pilih__tombol" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                        <span class="pilih__no" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="pilih__nama">{{ $m->teks('judul') }}</span>
                        @if($m->teks('deskripsi'))<span class="pilih__ket">{{ $m->teks('deskripsi') }}</span>@endif
                    </button>
                </li>
                @endforeach
            </ul>
        </div>
        <div class="papan kartu" aria-hidden="true">
            <svg viewBox="0 0 560 470" focusable="false">
                <g stroke="#0B2D72" stroke-opacity=".09">@for($x = 35; $x < 560; $x += 35)<path d="M{{ $x }} 0v470"/>@endfor @for($y = 25; $y < 470; $y += 35)<path d="M0 {{ $y }}h560"/>@endfor</g>
                @foreach($simpul as $i => [$x, $y])
                <path class="papan__jalur {{ $i === 0 ? 'nyala' : '' }}" data-simpul="{{ $i }}" d="M280 235H{{ round(280 + ($x - 280) * .45) }}L{{ round(280 + ($x - 280) * .62) }} {{ $y }}H{{ $x }}"/>
                @endforeach
                <rect x="196" y="140" width="168" height="190" rx="18" fill="#0B2D72"/>
                <path d="M222 140v-13M251 140v-13M280 140v-13M309 140v-13M338 140v-13M222 330v13M251 330v13M280 330v13M309 330v13M338 330v13" stroke="#0B2D72" stroke-width="6"/>
                <image href="{{ asset('images/situs/maskot.webp') }}" x="212" y="153" width="136" height="165"/>
                @foreach($simpul as $i => [$x, $y])
                <g class="papan__titik {{ $i === 0 ? 'nyala' : '' }}" data-simpul="{{ $i }}"><circle cx="{{ $x }}" cy="{{ $y }}" r="30"/><text x="{{ $x }}" y="{{ $y + 9 }}">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</text></g>
                @endforeach
            </svg>
            @foreach($belajar->values() as $i => $m)
            @if($m->gambar)<img src="{{ Storage::url($m->gambar) }}" alt="" class="papan__foto {{ $i === 0 ? 'nyala' : '' }}" data-simpul="{{ $i }}" loading="lazy">@endif
            @endforeach
        </div>
    </div>
</section>
