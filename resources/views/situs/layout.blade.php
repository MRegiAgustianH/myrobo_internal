@php
    use App\Models\Situs\Pengaturan;
    use App\Support\KontenSitus;
    $bahasa = app()->getLocale();
    $waUrl = KontenSitus::waUrl();
    $judulHalaman = trim($__env->yieldContent('judul'));
    $judulSitus = Pengaturan::tampil('seo_judul', $bahasa);
    $judulLengkap = $judulHalaman ? $judulHalaman . ' · MyRobo' : $judulSitus;
    $deskripsi = trim($__env->yieldContent('deskripsi')) ?: Pengaturan::tampil('seo_deskripsi', $bahasa);
    $ogGambar = Pengaturan::ambil('og_gambar') ? asset('storage/' . Pengaturan::ambil('og_gambar')) : asset('images/situs/og-default.jpg');
    $bannerBuram = KontenSitus::banner()['buram'];
@endphp
<!DOCTYPE html>
<html lang="{{ $bahasa }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judulLengkap }}</title>
    <meta name="description" content="{{ $deskripsi }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="alternate" hreflang="id" href="{{ situs_alternatif('id') }}">
    <link rel="alternate" hreflang="en" href="{{ situs_alternatif('en') }}">
    <link rel="alternate" hreflang="x-default" href="{{ situs_alternatif('id') }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="MyRobo School of Robotics">
    <meta property="og:title" content="{{ $judulLengkap }}">
    <meta property="og:description" content="{{ $deskripsi }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ogGambar }}">
    <meta property="og:locale" content="{{ $bahasa === 'en' ? 'en_US' : 'id_ID' }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#FBF6E8">

    <link rel="icon" href="{{ asset('images/tablogo.png') }}" type="image/png">
    {{-- .motion menyiapkan keadaan awal gerak sebelum halaman digambar; dicabut bila skripnya tidak datang (koreografi.js) --}}
    <script>(d=>{if(!matchMedia('(prefers-reduced-motion: reduce)').matches){d.classList.add('motion');window.batalGerak=setTimeout(()=>d.classList.remove('motion'),4000)}})(document.documentElement)</script>
    @viteReactRefresh
    @vite(['resources/css/site.css', 'resources/js/site/main.jsx'])
    @if($bannerBuram)<style>:root { --banner-buram: url({{ $bannerBuram }}); }</style>@endif
    @stack('kepala')
</head>
<body class="min-h-screen flex flex-col">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:bg-kuning focus:text-malam focus:px-4 focus:py-2 focus:rounded-tombol focus:border-2 focus:border-malam">
        {{ __('situs.menu.lewati') }}
    </a>

    @include('situs.partials.navbar', ['waUrl' => $waUrl])

    <main id="isi" class="flex-1">
        @yield('isi')
    </main>

    @include('situs.partials.footer', ['waUrl' => $waUrl])

    @if($waUrl)
    {{-- tombol WhatsApp melayang khusus HP; disembunyikan di ujung footer (tombol-wa.js) --}}
    <a data-wa-melayang href="{{ $waUrl }}" target="_blank" rel="noopener" aria-label="{{ Pengaturan::tampil('hero_cta') }}, WhatsApp"
       class="md:hidden fixed bottom-4 right-4 z-40 tombol">
        <span>{{ Pengaturan::tampil('hero_cta') }}</span>
        <span class="tombol__ikon">@include('situs.partials.ikon', ['nama' => 'whatsapp'])</span>
    </a>
    @endif

    @include('situs.partials.kerangka')
</body>
</html>
