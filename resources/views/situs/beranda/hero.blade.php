@php
    use App\Models\Situs\Pengaturan;
    $judul = Pengaturan::tampil('hero_judul');
    $sub = Pengaturan::tampil('hero_sub');
    $cta = Pengaturan::tampil('hero_cta');
    $banner = \App\Support\KontenSitus::banner();
@endphp
{{-- Poster: tulisan myrobo dan banner. Saat digulir banner membesar memenuhi layar, memburam, lalu judul dan
     tombol muncul (koreografi.js). Tanpa gerak, judul langsung tampil di atas banner buram. --}}
<section class="hero di-bawah-navbar" data-hero aria-labelledby="judul-hero">
    <div class="hero__panggung">
        <div class="hero__poster hero__atas" data-terbang="atas">
            @include('situs.partials.wordmark', ['kelas' => 'hero__merek', 'penuh' => true])
            <dl class="hero__info">
                @foreach(array_keys(__('situs.hero.info')) as $i => $label)
                <div><dt>{{ $label }}</dt><dd>{{ Pengaturan::tampil('hero_info_' . ($i + 1)) }}</dd></div>
                @endforeach
            </dl>
        </div>
        <div class="hero__poster">
            <div class="hero__garis" data-terbang="kiri" aria-hidden="true"></div>
            <div class="hero__celah" data-celah aria-hidden="true"></div>
        </div>
        <div class="hero__layar gelap" data-layar>
            {{-- data-pusat: letak mendatar yang dijaga di tengah bingkai; di banner bawaan logonya ada di 40% --}}
            <img class="hero__banner" src="{{ $banner['besar'] }}" data-pusat="{{ $banner['bawaan'] ? '0.4' : '0.5' }}"
                 srcset="{{ $banner['kecil'] }} 960w, {{ $banner['besar'] }} 1920w"
                 sizes="(max-width: 760px) 700px, 100vw" alt="MyRobo School of Robotics" width="1920" height="960" fetchpriority="high">
            <div class="hero__buram latar-banner" aria-hidden="true"></div>
            <div data-pulau="hero" class="hero__maskot">
                <img src="{{ asset('images/situs/maskot.webp') }}" alt="{{ __('situs.hero.maskot') }}" width="440" height="533"
                     class="w-full h-full object-contain maskot-cadangan">
            </div>
            <div class="hero__isi" data-hero-isi>
                <h1 id="judul-hero" class="hero__judul">{{ $judul }}</h1>
                <p class="hero__sub">{{ $sub }}</p>
                <div class="flex flex-wrap gap-3">
                    @if($waUrl)@include('situs.partials.tombol', ['url' => $waUrl, 'teks' => $cta])@endif
                    @include('situs.partials.tombol', ['url' => situs_route('situs.kursus'), 'teks' => __('situs.bagian.kursus_semua'), 'gaya' => 'garis'])
                </div>
            </div>
        </div>
        <div class="hero__poster hero__bawah" data-terbang="bawah">
            <p class="hero__slogan">{{ Pengaturan::tampil('hero_slogan') }}</p>
            <svg class="hero__sirkuit" viewBox="0 0 300 14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 7h120l8-5h70l8 5h82"/><circle cx="5" cy="7" r="4" fill="currentColor"/><circle cx="295" cy="7" r="4" fill="currentColor"/></svg>
        </div>
    </div>
</section>
