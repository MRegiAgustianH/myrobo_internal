@props(['data', 'periode' => null])

@php($periode ??= \App\Support\Periode::bulanIni())

{{-- Proporsi lunas vs belum: dua bagian dari satu keseluruhan → satu batang meter, bukan donat. --}}
<div {{ $attributes->merge(['class' => 'bg-white rounded-xl border border-gray-200 shadow-sm p-5']) }}>
    <div class="mb-3">
        <h3 class="text-sm font-semibold text-gray-800">Pembayaran {{ $periode->label() }}</h3>
        <p class="text-xs text-gray-500 mt-0.5">{{ $periode->setahun() ? 'Semua tagihan iuran sepanjang tahun' : 'Tagihan iuran bulanan' }}</p>
    </div>

    @if($data['total'] > 0)
        <p class="text-3xl font-semibold text-gray-900 tabular-nums">{{ $data['persen'] }}%</p>
        <p class="text-sm text-gray-500 mb-4">sudah lunas</p>

        <div class="flex h-3 w-full gap-0.5 rounded-full overflow-hidden bg-gray-100"
             role="img" aria-label="{{ $data['lunas'] }} lunas, {{ $data['belum'] }} belum lunas">
            @if($data['lunas'] > 0)
            <div class="h-full bg-[#257de0]" style="width: {{ $data['lunas'] / $data['total'] * 100 }}%"></div>
            @endif
            @if($data['belum'] > 0)
            <div class="h-full bg-gray-300" style="width: {{ $data['belum'] / $data['total'] * 100 }}%"></div>
            @endif
        </div>

        <dl class="grid grid-cols-2 gap-3 mt-4 text-sm">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-sm bg-[#257de0]"></span>
                <dt class="text-gray-500">Lunas</dt>
                <dd class="ml-auto font-semibold text-gray-900 tabular-nums">{{ $data['lunas'] }}</dd>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-sm bg-gray-300"></span>
                <dt class="text-gray-500">Belum lunas</dt>
                <dd class="ml-auto font-semibold text-gray-900 tabular-nums">{{ $data['belum'] }}</dd>
            </div>
        </dl>
    @else
        <div class="h-32 flex flex-col items-center justify-center text-center border border-dashed border-gray-200 rounded-lg">
            <p class="text-sm text-gray-500">Belum ada pembayaran yang diinput untuk periode ini.</p>
        </div>
    @endif
</div>
