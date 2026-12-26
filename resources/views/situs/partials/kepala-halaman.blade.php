{{-- Kepala halaman detail: pendek, berlatar banner resmi yang diburamkan, dengan garis sirkuit (DESIGN.md: halaman detail) --}}
<section class="di-bawah-navbar latar-banner text-white" aria-labelledby="judul-halaman">
    <div class="wadah pt-10 pb-12 md:pt-16 md:pb-16">
        @isset($kembali)
        <a href="{{ $kembali[0] }}" class="inline-flex items-center gap-1 min-h-[44px] text-kabut hover:text-white">
            @include('situs.partials.ikon', ['nama' => 'kiri', 'kelas' => 'w-4 h-4']) {{ $kembali[1] }}
        </a>
        @endisset
        <h1 id="judul-halaman" class="text-krem font-bold text-4xl md:text-6xl text-balance">{{ $judul }}</h1>
        @isset($sub)<p class="mt-4 text-lg md:text-xl text-white/95 max-w-3xl">{{ $sub }}</p>@endisset
        <div class="garis-sirkuit mt-8 w-40" aria-hidden="true"></div>
    </div>
</section>
