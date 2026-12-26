{{-- Kepala halaman menu: kartu berisi banner resmi yang diburamkan (permintaan pemilik, 26 Des 2026) --}}
<section class="di-bawah-navbar bg-kertas" aria-labelledby="judul-halaman">
    <div class="wadah pt-3 pb-6">
        <div class="kepala-halaman latar-banner gelap text-white">
            @isset($kembali)
            <a href="{{ $kembali[0] }}" class="inline-flex items-center gap-1 min-h-[44px] mb-2 text-kabut font-semibold hover:text-white">
                @include('situs.partials.ikon', ['nama' => 'kiri', 'kelas' => 'w-4 h-4']) {{ $kembali[1] }}
            </a>
            @endisset
            <h1 id="judul-halaman" class="text-krem font-extrabold tracking-[-0.04em] leading-[1.05] text-[clamp(2.1rem,5.4vw,5rem)] text-balance break-words">{{ $judul }}</h1>
            @isset($sub)<p class="mt-5 text-lg md:text-xl text-white/95 max-w-3xl">{{ $sub }}</p>@endisset
        </div>
    </div>
</section>
