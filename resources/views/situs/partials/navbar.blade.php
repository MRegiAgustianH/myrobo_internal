@php
    $menu = [
        ['situs.kursus', 'situs.menu.kursus'],
        ['situs.program-sekolah', 'situs.menu.program_sekolah'],
        ['situs.kompetisi', 'situs.menu.kompetisi'],
        ['situs.tentang', 'situs.menu.tentang'],
    ];
    $aktif = fn (string $nama) => request()->routeIs($nama, 'en.' . $nama, $nama . '.*', 'en.' . $nama . '.*');
    $bahasaLain = app()->getLocale() === 'en' ? 'id' : 'en';
@endphp
{{-- kotak mengambang: header sendiri tembus klik, hanya kotak putihnya yang menerima pointer --}}
<header class="navbar-mengambang sticky top-0 z-50 pointer-events-none px-3 sm:px-6 pt-3 md:pt-4">
    <div class="pointer-events-auto navbar-kotak mx-auto max-w-[1240px]">
    <div class="flex items-center justify-between gap-2 sm:gap-4 h-[60px] px-3 sm:pl-5 sm:pr-2">
        <a href="{{ situs_route('situs.beranda') }}" class="shrink-0" aria-label="MyRobo School of Robotics, {{ __('situs.menu.beranda') }}">
            <img src="{{ asset('images/situs/logo-myrobo.png') }}" alt="MyRobo School of Robotics" width="447" height="154" class="h-8 min-[360px]:h-10 w-auto">
        </a>

        <nav aria-label="{{ __('situs.menu.utama') }}" class="hidden lg:block">
            <ul class="menu-utama flex items-center gap-1" data-menu-utama>
                <li class="menu-peluncur" data-peluncur aria-hidden="true"></li>
                @foreach($menu as [$nama, $label])
                <li>
                    <a href="{{ situs_route($nama) }}" @if($aktif($nama)) aria-current="page" @endif
                       class="inline-flex items-center min-h-[44px] px-2.5 xl:px-4 whitespace-nowrap rounded-[9px] font-bold text-[15px] text-malam aria-[current]:bg-krem">
                        {{ __($label) }}
                    </a>
                </li>
                @endforeach
            </ul>
        </nav>

        <div class="flex items-center gap-1 min-[360px]:gap-2">
            <a href="{{ situs_alternatif($bahasaLain) }}" hreflang="{{ $bahasaLain }}" lang="{{ $bahasaLain }}"
               class="inline-flex items-center gap-1.5 min-h-[44px] min-w-[44px] px-2 min-[360px]:px-3 rounded-tombol text-malam font-medium hover:bg-krem">
                @include('situs.partials.ikon', ['nama' => 'bahasa', 'kelas' => 'w-5 h-5'])
                <span>{{ $bahasaLain === 'en' ? 'EN' : 'ID' }}</span>
                <span class="sr-only">, {{ __('situs.bahasa.ganti_aria') }}</span>
            </a>
            @if($waUrl)
            <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="hidden md:inline-flex items-center min-h-[44px] px-5 rounded-[9px] bg-kuning border-2 border-malam text-malam font-bold whitespace-nowrap transition-colors hover:bg-malam hover:text-white">
                {{ \App\Models\Situs\Pengaturan::tampil('hero_cta') }}
            </a>
            @endif
            <button type="button" data-menu-tombol aria-expanded="false" aria-controls="menu-hp"
                    class="lg:hidden inline-flex items-center gap-1.5 min-h-[44px] px-2.5 min-[360px]:px-3 rounded-[9px] bg-malam text-white font-bold">
                @include('situs.partials.ikon', ['nama' => 'menu', 'kelas' => 'w-5 h-5'])
                <span>{{ __('situs.menu.buka') }}</span>
            </button>
        </div>
    </div>

    <div id="menu-hp" hidden class="lg:hidden border-t border-malam/10 max-h-[calc(100dvh-6rem)] overflow-y-auto">
        <nav aria-label="{{ __('situs.menu.utama') }} (HP)" class="p-3">
            <ul class="flex flex-col gap-1">
                @foreach($menu as [$nama, $label])
                <li>
                    <a href="{{ situs_route($nama) }}" @if($aktif($nama)) aria-current="page" @endif
                       class="flex items-center min-h-[48px] px-4 rounded-tombol text-lg font-medium text-malam hover:bg-krem {{ $aktif($nama) ? 'bg-krem' : '' }}">
                        {{ __($label) }}
                    </a>
                </li>
                @endforeach
            </ul>
        </nav>
    </div>
    </div>
</header>
