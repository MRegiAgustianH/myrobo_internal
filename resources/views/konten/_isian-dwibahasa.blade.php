{{-- $isian: kunci => [label, input|textarea, batas huruf, keterangan]. Memakai $nilai dan $kelasInput dari halaman pemanggil. --}}
@foreach($isian as $kunci => [$label, $jenisIsian, $batas, $keterangan])
<fieldset>
    <legend class="font-medium text-gray-800 mb-1">{{ $label }}@if($batas <= 300) <span class="font-normal text-gray-500">(maks. {{ $batas }} huruf)</span>@endif</legend>
    @if($keterangan)<p class="text-xs text-gray-600 mb-1">{{ $keterangan }}</p>@endif
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        @foreach(['id' => 'Indonesia', 'en' => 'English (opsional)'] as $bahasa => $labelBahasa)
        @php
            $nama = "{$kunci}_{$bahasa}";
            // Inggris yang kosong mengikuti isian Indonesia; bila itu juga kosong, teks bawaan Inggris
            $contoh = $bahasa === 'en' && filled($nilai("{$kunci}_id"))
                ? 'Kosong = memakai teks Indonesia'
                : \App\Models\Situs\Pengaturan::bawaan($kunci, $bahasa);
        @endphp
        <div>
            <label for="{{ $nama }}" class="block text-xs text-gray-600 mb-1">{{ $labelBahasa }}</label>
            @if($jenisIsian === 'textarea')
            <textarea id="{{ $nama }}" name="{{ $nama }}" rows="3" maxlength="{{ $batas }}" class="{{ $kelasInput }}" placeholder="{{ $contoh }}">{{ $nilai($nama) }}</textarea>
            @else
            <input id="{{ $nama }}" name="{{ $nama }}" value="{{ $nilai($nama) }}" maxlength="{{ $batas }}" class="{{ $kelasInput }}" placeholder="{{ $contoh }}">
            @endif
        </div>
        @endforeach
    </div>
</fieldset>
@endforeach
