@props(['periode', 'pilihanTahun'])

@php
    $namaBulan = collect(range(1, 12))->mapWithKeys(fn ($b) => [$b => \Carbon\Carbon::create(2000, $b, 1)->translatedFormat('F')]);
    // bulan setelah bulan ini pada tahun berjalan belum punya data, jadi tidak bisa dipilih
    $bulanTerakhir = $periode->tahun === now()->year ? now()->month : 12;
@endphp

{{-- Filter periode dashboard: berganti pilihan langsung memuat ulang (form GET, tanpa tombol terapkan). --}}
<form method="GET" action="{{ url()->current() }}" data-filter-periode
      {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-between gap-3 mb-6']) }}>
    <p class="text-sm text-gray-500">
        Menampilkan data <span class="font-semibold text-gray-900">{{ $periode->label() }}</span>
    </p>

    <div class="flex items-center gap-2">
        <label for="filter-bulan" class="sr-only">Bulan</label>
        <select id="filter-bulan" name="bulan" onchange="this.form.submit()"
                class="bg-white border border-gray-300 rounded-lg pl-3 pr-8 py-2 text-sm text-gray-800 focus:border-gray-500 focus:ring-gray-500">
            <option value="{{ \App\Support\Periode::SEMUA }}" @selected($periode->setahun())>Semua bulan</option>
            @foreach($namaBulan as $nomor => $nama)
                <option value="{{ $nomor }}" @selected($periode->bulan === $nomor) @disabled($nomor > $bulanTerakhir)>{{ $nama }}</option>
            @endforeach
        </select>

        <label for="filter-tahun" class="sr-only">Tahun</label>
        <select id="filter-tahun" name="tahun" onchange="this.form.submit()"
                class="bg-white border border-gray-300 rounded-lg pl-3 pr-8 py-2 text-sm text-gray-800 focus:border-gray-500 focus:ring-gray-500">
            @foreach($pilihanTahun as $tahun)
                <option value="{{ $tahun }}" @selected($periode->tahun === $tahun)>{{ $tahun }}</option>
            @endforeach
        </select>

        @unless($periode->sekarang())
            <a href="{{ url()->current() }}"
               class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-700 hover:text-gray-900 border border-gray-300 hover:bg-gray-50 rounded-lg px-3 py-2 transition">
                <i data-feather="rotate-ccw" class="w-3.5 h-3.5"></i>
                Bulan ini
            </a>
        @endunless
    </div>
</form>
