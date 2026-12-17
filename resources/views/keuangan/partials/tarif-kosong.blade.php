{{-- Daftar sekolah / home private yang tarifnya belum diatur, dengan pintasan ke modal Set Gaji --}}
<div class="mt-1 flex flex-col items-end gap-0.5 text-xs font-normal">
    @foreach($tanpaTarif as $t)
        @if($bolehSetTarif)
        <button type="button"
                onclick="openModalGaji(@js($t['jenis']), 0, @js($t['id']))"
                class="text-gray-600 hover:text-gray-900 underline decoration-dotted">
            Set tarif {{ $t['nama'] }}
        </button>
        @else
        <span class="text-gray-500">{{ $t['nama'] }}: minta admin mengatur tarif</span>
        @endif
    @endforeach
</div>
