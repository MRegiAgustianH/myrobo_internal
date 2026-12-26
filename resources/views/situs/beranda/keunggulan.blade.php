@php
    // Titik sorot pada gambar maskot (persen): antena, panel dahi, mata, telinga, badan, kaki. Berulang bila isinya lebih banyak.
    $titik = [[16, 4], [51, 25], [37, 46], [86, 46], [50, 83], [32, 94]];
    $n = $keunggulan->count();
@endphp
<section id="keunggulan" class="bedah" style="--n: {{ $n }}" data-bedah aria-labelledby="judul-keunggulan">
    @include('situs.partials.ombak', ['warna' => '#fff'])
    <div class="bedah__panggung">
        <div class="wadah" data-bedah-kepala>
            @include('situs.partials.kepala-bagian', ['id' => 'judul-keunggulan', 'judul' => __('situs.bagian.keunggulan'), 'topik' => __('situs.bagian.topik.keunggulan'), 'nomor' => $nomorBab['keunggulan'] ?? null, 'sub' => null, 'tautan' => null])
        </div>
        <div class="bedah__celah" data-celah aria-hidden="true"></div>
        <div class="bedah__layar gelap" data-layar>
            <div class="bedah__kamera" data-kamera aria-hidden="true">
                <div class="bedah__adegan">@include('situs.partials.adegan-kelas')</div>
                <div class="bedah__maskot" data-bedah-maskot>
                    <img src="{{ asset('images/situs/maskot.webp') }}" alt="" width="440" height="533" loading="lazy">
                    <span class="bedah__fokus" data-fokus></span>
                </div>
            </div>
            <div class="bedah__hud terang" data-hud>
                <ul class="bedah__kartu">
                    @foreach($keunggulan as $k)
                    <li class="bedah__item {{ $loop->first ? 'nyala' : '' }}" data-titik="{{ implode(',', $titik[$loop->index % 6]) }}">
                        @if($k->gambar)<img src="{{ Storage::url($k->gambar) }}" alt="" loading="lazy">@endif
                        <span class="bedah__no" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }} <small>/ {{ str_pad($n, 2, '0', STR_PAD_LEFT) }}</small></span>
                        <h3>{{ $k->teks('judul') }}</h3>
                        @if($k->teks('deskripsi'))<p>{{ $k->teks('deskripsi') }}</p>@endif
                    </li>
                    @endforeach
                </ul>
                @if($n > 1)
                <div class="bedah__dok">
                    <div class="bedah__tombol">
                        @foreach($keunggulan as $k)
                        <button type="button" aria-label="{{ __('situs.bagian.lihat_keunggulan', ['n' => $loop->iteration]) }}" @if($loop->first) aria-current="true" @endif>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</button>
                        @endforeach
                    </div>
                    <div class="bedah__maju" aria-hidden="true"><i data-maju></i></div>
                </div>
                @endif
            </div>
        </div>
    </div>
</section>
