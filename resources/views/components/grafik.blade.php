@props([
    'judul',
    'keterangan' => null,
    'jenis' => 'bar',      // bar | barH | line
    'label' => [],
    'seri' => [],          // [['nama' => 'Kas masuk', 'data' => [...]], ...]
    'format' => 'angka',   // angka | rupiah | persen
    'max' => null,
    'tinggi' => 'h-64',
    'kosong' => 'Belum ada data untuk periode ini.',
])

@php
    $adaData = collect($seri)->flatMap(fn ($s) => $s['data'])->filter(fn ($v) => $v !== null && $v != 0)->isNotEmpty();
    $konfigurasi = json_encode(['jenis' => $jenis, 'label' => $label, 'seri' => $seri, 'format' => $format, 'max' => $max]);
    $tampil = function ($v) use ($format) {
        if ($v === null) return '—';
        return match ($format) {
            'rupiah' => 'Rp ' . number_format($v, 0, ',', '.'),
            'persen' => str_replace('.', ',', (string) $v) . '%',
            default  => number_format($v, 0, ',', '.'),
        };
    };
@endphp

<div {{ $attributes->merge(['class' => 'bg-white rounded-xl border border-gray-200 shadow-sm p-5']) }}>
    <div class="mb-3">
        <h3 class="text-sm font-semibold text-gray-800">{{ $judul }}</h3>
        @if($keterangan)
        <p class="text-xs text-gray-500 mt-0.5">{{ $keterangan }}</p>
        @endif
    </div>

    @if($adaData)
        <div class="relative {{ $tinggi }}">
            <canvas role="img" aria-label="{{ $judul }}"
                    data-grafik="{{ $konfigurasi }}"></canvas>
        </div>

        {{-- tampilan tabel: untuk pembaca layar, cetak, dan membaca angka persis --}}
        <details class="mt-3 group">
            <summary class="text-xs text-gray-500 cursor-pointer hover:text-gray-800 select-none">Lihat tabel data</summary>
            <div class="overflow-x-auto mt-2">
                <table class="w-full text-xs">
                    <thead class="text-gray-500 border-b">
                        <tr>
                            <th class="py-1.5 pr-3 text-left font-medium"></th>
                            @foreach($seri as $s)
                            <th class="py-1.5 px-2 text-right font-medium">{{ $s['nama'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-800 tabular-nums">
                        @foreach($label as $i => $l)
                        <tr>
                            <td class="py-1.5 pr-3 text-gray-600">{{ $l }}</td>
                            @foreach($seri as $s)
                            <td class="py-1.5 px-2 text-right">{{ $tampil($s['data'][$i] ?? null) }}</td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @else
        <div class="{{ $tinggi }} flex flex-col items-center justify-center text-center border border-dashed border-gray-200 rounded-lg">
            <i data-feather="bar-chart-2" class="w-6 h-6 text-gray-300 mb-2"></i>
            <p class="text-sm text-gray-500">{{ $kosong }}</p>
        </div>
    @endif
</div>
