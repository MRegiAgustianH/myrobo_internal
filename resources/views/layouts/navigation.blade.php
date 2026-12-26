{{-- OVERLAY MOBILE --}}
<div
    x-show="sidebarOpen" x-cloak
    @click="tutup()"
    x-transition.opacity
    class="fixed inset-0 z-30 bg-black/40 lg:hidden">
</div>

{{-- SIDEBAR --}}
<aside id="sidebar" aria-label="Menu utama"
    class="sidebar fixed lg:sticky top-0 left-0 z-40 shrink-0
           w-72 max-w-[85vw] lg:max-w-none lg:w-56
           bg-[#8FBFC2]
           transition-[transform,visibility] duration-300 ease-out motion-reduce:transition-none
           invisible -translate-x-full lg:visible lg:translate-x-0
           flex flex-col text-gray-800 shadow-xl"
    :class="{ 'invisible -translate-x-full': !sidebarOpen, 'visible translate-x-0': sidebarOpen }"
    @touchstart.passive="mulaiGeser($event)" @touchend.passive="selesaiGeser($event)">

    {{-- LOGO + TOMBOL TUTUP (MOBILE) --}}
    <div class="relative flex justify-center items-center pt-4 pb-2 shrink-0">
        <img src="{{ asset('images/applogo.png') }}"
            alt="MyRobo" class="h-14 lg:h-24 object-contain drop-shadow-sm select-none">

        <button
            type="button" x-ref="tutupMenu" @click="tutup()"
            class="absolute top-2 right-2 w-11 h-11 inline-flex items-center justify-center rounded-lg
                   text-gray-700 hover:bg-white/60 active:bg-white/80
                   transition lg:hidden"
            aria-label="Tutup menu">
            <i data-feather="x" class="w-5 h-5"></i>
        </button>
    </div>


    {{-- NAV --}}
    <nav
        class="sidebar__nav flex-1 min-h-0 px-3 space-y-6 overflow-y-auto overscroll-contain text-sm pb-6
               scrollbar-thin scrollbar-thumb-white/40 scrollbar-track-transparent">

    @php
        $menuClass = 'group flex items-center gap-3 px-3 py-3 lg:py-2.5 rounded-xl transition-all duration-200';
        $active = 'menu-aktif bg-white text-gray-900 font-semibold shadow';
        $hover  = 'hover:bg-white/80 hover:translate-x-1';
    @endphp

    {{-- ================= ADMIN / SUPERADMIN / ADMIN CABANG ================= --}}
    @if(in_array(Auth::user()->role, ['superadmin', 'admin', 'admin_cabang']))

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-700 mb-2 px-3">
            Utama
        </p>

        <a href="{{ route('dashboard') }}"
           class="{{ $menuClass }} {{ request()->routeIs('dashboard') ? $active : $hover }}">
            <i data-feather="home" class="w-4 h-4"></i>
            Dashboard
        </a>

        <a href="{{ route('sekolah.index') }}" data-module="sekolah"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('sekolah.*') ? $active : $hover }}">
            <i data-feather="grid" class="w-4 h-4"></i>
            Sekolah
        </a>

        @if(Auth::user()->role === 'superadmin')
        <a href="{{ route('cabang.index') }}" data-module="cabang"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('cabang.*') ? $active : $hover }}">
            <i data-feather="map-pin" class="w-4 h-4"></i>
            Cabang
        </a>
        <a href="{{ route('permissions.index') }}"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('permissions.*') ? $active : $hover }}">
            <i data-feather="shield" class="w-4 h-4"></i>
            Hak Akses
        </a>
        @endif

        <a href="{{ route('users.index') }}" data-module="users"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('users.*') ? $active : $hover }}">
            <i data-feather="users" class="w-4 h-4"></i>
            User
        </a>

        <a href="{{ route('home-private.index') }}" data-module="home-private"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('home-private.*') ? $active : $hover }}">
            <i data-feather="globe" class="w-4 h-4"></i>
            Home Private
        </a>
    </div>

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-700 mb-2 px-3">
            Penjadwalan
        </p>

        <a href="{{ route('admin.materi.index') }}" data-module="materi"
           class="{{ $menuClass }} {{ request()->routeIs('admin.materi.*', 'materi.*') ? $active : $hover }}">
            <i data-feather="book-open" class="w-4 h-4"></i>
            Materi
        </a>

        <a href="{{ route('jadwal.index') }}" data-module="jadwal"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('jadwal.*') ? $active : $hover }}">
            <i data-feather="calendar" class="w-4 h-4"></i>
            Jadwal
        </a>
    </div>

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-700 mb-2 px-3">
            Keuangan
        </p>

        <a href="{{ route('keuangan.cashflow') }}" data-module="keuangan"
           class="{{ $menuClass }} {{ request()->routeIs('keuangan.cashflow') ? $active : $hover }}">
            <i data-feather="activity" class="w-4 h-4"></i>
            Arus Kas (Cashflow)
        </a>

        <a href="{{ route('keuangan.index') }}" data-module="keuangan"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('keuangan.index') ? $active : $hover }}">
            <i data-feather="arrow-up-right" class="w-4 h-4"></i>
            Pengeluaran
        </a>

        <a href="{{ route('pembayaran.index') }}" data-module="pembayaran"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('pembayaran.index') ? $active : $hover }}">
            <i data-feather="credit-card" class="w-4 h-4"></i>
            Pembayaran
        </a>

        <a href="{{ route('pembayaran.invoice.form') }}" data-module="pembayaran"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('pembayaran.invoice.*') ? $active : $hover }}">
            <i data-feather="file-text" class="w-4 h-4"></i>
            Cetak Invoice
        </a>
    </div>

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-700 mb-2 px-3">
            Laporan
        </p>

        <a href="{{ route('admin.rapor-tugas.index') }}" data-module="rapor-tugas"
           class="{{ $menuClass }} {{ request()->routeIs('admin.rapor-tugas.*') ? $active : $hover }}">
            <i data-feather="bar-chart-2" class="w-4 h-4"></i>
            Penugasan Rapor
        </a>

        <a href="{{ route('absensi.rekap.filter') }}" data-module="absensi"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('absensi.rekap.*') ? $active : $hover }}">
            <i data-feather="clipboard" class="w-4 h-4"></i>
            Rekap Absensi
        </a>

        <a href="{{ route('pembayaran.rekap') }}" data-module="pembayaran"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('pembayaran.rekap') ? $active : $hover }}">
            <i data-feather="dollar-sign" class="w-4 h-4"></i>
            Rekap Pembayaran
        </a>

        <a href="{{ route('rapor-template.edit') }}" data-module="template-rapor"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('rapor-template.*') ? $active : $hover }}">
            <i data-feather="file-text" class="w-4 h-4"></i>
            Template Rapor
        </a>

        <a href="{{ route('log-aktivitas.index') }}"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('log-aktivitas.*') ? $active : $hover }}">
            <i data-feather="list" class="w-4 h-4"></i>
            Log Aktivitas
        </a>
    </div>

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-700 mb-2 px-3">
            Inventaris
        </p>

        <a href="{{ route('aset.index') }}" data-module="aset"
           class="{{ $menuClass }} {{ request()->routeIs('aset.*') ? $active : $hover }}">
            <i data-feather="box" class="w-4 h-4"></i>
            Data Aset
        </a>
    </div>

    @endif

    {{-- ================= INSTRUKTUR ================= --}}
    @if(Auth::user()->role === 'instruktur')

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-600 mb-2 px-3">
            Instruktur
        </p>

        <a href="{{ route('dashboard') }}"
           class="{{ $menuClass }} {{ request()->routeIs('dashboard.instruktur') ? $active : $hover }}">
            <i data-feather="home" class="w-4 h-4"></i>
            Dashboard
        </a>

        <a href="{{ route('jadwal.index') }}"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('jadwal.*') ? $active : $hover }}">
            <i data-feather="calendar" class="w-4 h-4"></i>
            Jadwal Saya
        </a>

        <a href="{{ route('admin.materi.index') }}"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('admin.materi.*', 'materi.*') ? $active : $hover }}">
            <i data-feather="book-open" class="w-4 h-4"></i>
            Materi & Modul
        </a>

        <a href="{{ route('instruktur.rapor-tugas.index') }}"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('instruktur.rapor-tugas.*') ? $active : $hover }}">
            <i data-feather="file-text" class="w-4 h-4"></i>
            Tugas Rapor
        </a>
    </div>

    @endif

    {{-- ================= ADMIN SEKOLAH ================= --}}
    @if(Auth::user()->isAdminSekolah())

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-700 mb-2 px-3">
            Admin Sekolah
        </p>

        <a href="{{ route('dashboard') }}"
           class="{{ $menuClass }} {{ request()->routeIs('dashboard.admin_sekolah') ? $active : $hover }}">
            <i data-feather="home" class="w-4 h-4"></i>
            Dashboard
        </a>

        <a href="{{ route('absensi.rekap.filter') }}"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('absensi.rekap.*') ? $active : $hover }}">
            <i data-feather="clipboard" class="w-4 h-4"></i>
            Rekap Absensi
        </a>

        <a href="{{ route('pembayaran.rekap') }}"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('pembayaran.rekap') ? $active : $hover }}">
            <i data-feather="dollar-sign" class="w-4 h-4"></i>
            Rekap Pembayaran
        </a>
    </div>

    @endif

    {{-- ================= BENDAHARA ================= --}}
    @if(Auth::user()->role === 'bendahara')

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-700 mb-2 px-3">
            Bendahara
        </p>

        <a href="{{ route('dashboard') }}"
           class="{{ $menuClass }} {{ request()->routeIs('dashboard') ? $active : $hover }}">
            <i data-feather="home" class="w-4 h-4"></i>
            Dashboard
        </a>
    </div>

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-700 mb-2 px-3">
            Keuangan
        </p>

        <a href="{{ route('keuangan.cashflow') }}" data-module="keuangan"
           class="{{ $menuClass }} {{ request()->routeIs('keuangan.cashflow') ? $active : $hover }}">
            <i data-feather="activity" class="w-4 h-4"></i>
            Arus Kas (Cashflow)
        </a>

        <a href="{{ route('keuangan.index') }}" data-module="keuangan"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('keuangan.index') ? $active : $hover }}">
            <i data-feather="arrow-up-right" class="w-4 h-4"></i>
            Pengeluaran
        </a>

        <a href="{{ route('pembayaran.index') }}"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('pembayaran.index') ? $active : $hover }}">
            <i data-feather="credit-card" class="w-4 h-4"></i>
            Pembayaran
        </a>

        <a href="{{ route('pembayaran.invoice.form') }}"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('pembayaran.invoice.*') ? $active : $hover }}">
            <i data-feather="file-text" class="w-4 h-4"></i>
            Cetak Invoice
        </a>
        
        <a href="{{ route('pembayaran.rekap') }}"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('pembayaran.rekap') ? $active : $hover }}">
            <i data-feather="dollar-sign" class="w-4 h-4"></i>
            Rekap Pembayaran
        </a>
    </div>

    @endif

    {{-- ================= SEKRETARIS ================= --}}
    @if(Auth::user()->role === 'sekretaris')

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-700 mb-2 px-3">
            Sekretaris
        </p>

        <a href="{{ route('dashboard') }}"
           class="{{ $menuClass }} {{ request()->routeIs('dashboard') ? $active : $hover }}">
            <i data-feather="home" class="w-4 h-4"></i>
            Dashboard
        </a>
    </div>

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-700 mb-2 px-3">
            Penjadwalan
        </p>

        <a href="{{ route('jadwal.index') }}"
           class="{{ $menuClass }} {{ request()->routeIs('jadwal.*') ? $active : $hover }}">
            <i data-feather="calendar" class="w-4 h-4"></i>
            Kelola Jadwal
        </a>

        <a href="{{ route('absensi.rekap.filter') }}"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('absensi.rekap.*') ? $active : $hover }}">
            <i data-feather="clipboard" class="w-4 h-4"></i>
            Rekap Absensi
        </a>
    </div>

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-700 mb-2 px-3">
            Akademik
        </p>

        <a href="{{ route('admin.rapor-tugas.index') }}"
           class="{{ $menuClass }} {{ request()->routeIs('admin.rapor-tugas.*') ? $active : $hover }}">
            <i data-feather="bar-chart-2" class="w-4 h-4"></i>
            Penugasan Rapor
        </a>

        <a href="{{ route('rapor-template.edit') }}" data-module="template-rapor"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('rapor-template.*') ? $active : $hover }}">
            <i data-feather="file-text" class="w-4 h-4"></i>
            Template Rapor
        </a>
    </div>

    @endif

    {{-- ================= ACADEMIC DEVELOPMENT ================= --}}
    @if(Auth::user()->role === 'academic_development')

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-700 mb-2 px-3">
            Inventaris
        </p>

        <a href="{{ route('dashboard') }}"
           class="{{ $menuClass }} {{ request()->routeIs('dashboard') ? $active : $hover }}">
            <i data-feather="home" class="w-4 h-4"></i>
            Dashboard
        </a>

        <a href="{{ route('aset.index') }}" data-module="aset"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('aset.*') ? $active : $hover }}">
            <i data-feather="box" class="w-4 h-4"></i>
            Data Aset
        </a>
    </div>

    @endif

    {{-- ================= MARKETING (konten website publik) ================= --}}
    @if(in_array(Auth::user()->role, ['superadmin', 'admin', 'marketing']))

    <div>
        <p class="text-[11px] uppercase tracking-wider text-gray-700 mb-2 px-3">
            Website
        </p>

        @if(Auth::user()->role === 'marketing')
        <a href="{{ route('dashboard') }}"
           class="{{ $menuClass }} {{ request()->routeIs('dashboard') ? $active : $hover }}">
            <i data-feather="home" class="w-4 h-4"></i>
            Dashboard
        </a>
        @endif

        <a href="{{ route('konten.index') }}" data-module="konten-website"
           class="{{ $menuClass }} mt-1 {{ request()->routeIs('konten.*') ? $active : $hover }}">
            <i data-feather="globe" class="w-4 h-4"></i>
            Konten Website
        </a>
    </div>

    @endif

    </nav>

    {{-- PROFILE --}}
    <div class="border-t border-white/40 px-3 py-3 lg:p-4 text-xs shrink-0">

        <div class="flex items-center gap-3 mb-2 lg:mb-4 px-1 lg:px-0">
            <div
                class="w-10 h-10 shrink-0 rounded-full bg-white text-gray-900
                       flex items-center justify-center shadow">
                <i data-feather="user" class="w-4 h-4"></i>
            </div>

            <div class="leading-tight overflow-hidden">
                <p class="font-semibold truncate">
                    {{ Auth::user()->name }}
                </p>
                <p class="text-[11px] text-gray-600">
                    {{ \App\Models\Permission::roles()[Auth::user()->role] ?? ucfirst(str_replace('_', ' ', Auth::user()->role)) }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2 lg:block">
        <a href="{{ route('profile.edit') }}"
           class="group flex items-center gap-3 px-3 py-3 lg:py-2 rounded-xl
                  hover:bg-white/80 transition">
            <i data-feather="settings" class="w-4 h-4"></i>
            Profil
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                class="w-full group flex items-center gap-3 px-3 py-3 lg:py-2 lg:mt-1 rounded-xl
                       hover:bg-white/80 transition">
                <i data-feather="log-out" class="w-4 h-4"></i>
                Logout
            </button>
        </form>
        </div>
    </div>

<script>
@if(auth()->check() && auth()->user()->role !== 'superadmin')
const inactiveModules = @json(App\Models\ModuleSetting::where('is_active', false)->pluck('module'));
document.querySelectorAll('aside [data-module]').forEach(el => {
    if (inactiveModules.includes(el.dataset.module)) {
        el.style.display = 'none';
    }
});
@endif
</script>
</aside>
