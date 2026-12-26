{{-- Satu isian form konten. Butuh Alpine: form (x-model) dan pilihGambar()/pratinjau untuk gambar. --}}
@php
    $wajib = $k['wajib'] ?? false;
    $tanda = $wajib ? '<span class="text-red-700" aria-hidden="true">*</span>' : '';
    $kelasInput = 'w-full border border-gray-300 rounded-lg px-3 py-2 focus:border-gray-900 focus:ring-gray-900';
    $contoh = isset($k['contoh']) ? 'mis. ' . $k['contoh'] : '';
@endphp

@if(str_starts_with($k['tipe'], 'dwibahasa'))
<fieldset>
    <legend class="font-medium text-gray-800 mb-1">{{ $k['label'] }} {!! $tanda !!}</legend>
    @isset($k['bantuan'])<p class="text-xs text-gray-600 mb-2">{{ $k['bantuan'] }}</p>@endisset
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        @foreach(['id' => 'Indonesia', 'en' => 'English (opsional)'] as $bahasa => $labelBahasa)
        <div>
            <label for="isian-{{ $nama }}-{{ $bahasa }}" class="block text-xs text-gray-600 mb-1">{{ $labelBahasa }}</label>
            @if($k['tipe'] === 'dwibahasa_panjang')
            <textarea id="isian-{{ $nama }}-{{ $bahasa }}" name="{{ $nama }}_{{ $bahasa }}" x-model="form.{{ $nama }}_{{ $bahasa }}" rows="4"
                      @if($wajib && $bahasa === 'id') required @endif class="{{ $kelasInput }}"
                      placeholder="{{ $bahasa === 'id' ? $contoh : 'Kosong = memakai teks Indonesia' }}"></textarea>
            @else
            <input id="isian-{{ $nama }}-{{ $bahasa }}" type="text" name="{{ $nama }}_{{ $bahasa }}" x-model="form.{{ $nama }}_{{ $bahasa }}"
                   maxlength="{{ $k['maks'] ?? 255 }}" @if($wajib && $bahasa === 'id') required @endif class="{{ $kelasInput }}"
                   placeholder="{{ $bahasa === 'id' ? $contoh : 'Kosong = memakai teks Indonesia' }}">
            @endif
        </div>
        @endforeach
    </div>
</fieldset>

@elseif($k['tipe'] === 'gambar')
<div>
    <label for="isian-{{ $nama }}" class="block font-medium text-gray-800 mb-1">{{ $k['label'] }}</label>
    <div class="flex items-start gap-4">
        <template x-if="pratinjau['{{ $nama }}'] || form.{{ $nama }}_url">
            <img :src="pratinjau['{{ $nama }}'] || form.{{ $nama }}_url" alt="Pratinjau {{ strtolower($k['label']) }}"
                 class="w-24 h-24 object-cover rounded-lg border border-gray-200">
        </template>
        <div class="flex-1">
            <input id="isian-{{ $nama }}" type="file" name="{{ $nama }}" accept="image/jpeg,image/png,image/webp"
                   @change="pilihGambar('{{ $nama }}', $event)"
                   class="block w-full text-sm text-gray-700 file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border file:border-gray-300 file:bg-white file:text-gray-800 hover:file:bg-gray-50">
            <p class="text-xs text-gray-600 mt-1">
                JPG, PNG, atau WebP, maksimal 10 MB. Gambar besar diperkecil otomatis.
                <span x-show="form.id && form.{{ $nama }}_url">Kosongkan untuk tetap memakai gambar sekarang.</span>
            </p>
        </div>
    </div>
</div>

@else
<div>
    <label for="isian-{{ $nama }}" class="block font-medium text-gray-800 mb-1">{{ $k['label'] }} {!! $tanda !!}</label>
    @isset($k['bantuan'])<p class="text-xs text-gray-600 mb-1">{{ $k['bantuan'] }}</p>@endisset
    @if($k['tipe'] === 'teks_panjang')
    <textarea id="isian-{{ $nama }}" name="{{ $nama }}" x-model="form.{{ $nama }}" rows="3" maxlength="{{ $k['maks'] ?? 5000 }}"
              @if($wajib) required @endif class="{{ $kelasInput }}" placeholder="{{ $contoh }}"></textarea>
    @else
    <input id="isian-{{ $nama }}" name="{{ $nama }}" x-model="form.{{ $nama }}"
           type="{{ ['url' => 'url', 'desimal' => 'number', 'tanggal' => 'date'][$k['tipe']] ?? 'text' }}"
           @if($k['tipe'] === 'desimal') step="any" min="{{ $k['min'] }}" max="{{ $k['max'] }}" @endif
           @if(isset($k['maks'])) maxlength="{{ $k['maks'] }}" @endif
           @if($wajib) required @endif class="{{ $kelasInput }}" placeholder="{{ $contoh }}">
    @endif
</div>
@endif
