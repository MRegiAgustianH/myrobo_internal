@extends('layouts.app')

@section('header')
Konten Website · {{ $def['judul'] }}
@endsection

@section('content')

@php
    $bolehTambah = user_can('konten-website', 'create');
    $bolehUbah   = user_can('konten-website', 'update');
    $bolehHapus  = user_can('konten-website', 'delete');
    $kolomGambar = \App\Support\JenisKonten::kolomGambar($def);

    // nilai kosong untuk form tambah
    $kosong = ['id' => null, 'tampil' => true];
    foreach ($def['kolom'] as $nama => $k) {
        if ($k['tipe'] === 'gambar') { $kosong[$nama . '_url'] = null; continue; }
        foreach (str_starts_with($k['tipe'], 'dwibahasa') ? ["{$nama}_id", "{$nama}_en"] : [$nama] as $kol) { $kosong[$kol] = ''; }
    }
    // isian sebelumnya bila validasi gagal: modal dibuka lagi dengan isi yang sama
    $awal = $kosong;
    if ($errors->any()) {
        foreach ($kosong as $kol => $v) { if (! str_ends_with($kol, '_url')) { $awal[$kol] = old($kol, $v); } }
        $awal['id'] = old('_item_id') ?: null;
        $awal['tampil'] = (bool) old('tampil');
    }
    $dataBaris = function ($item) use ($kosong) {
        $d = ['id' => $item->id, 'tampil' => (bool) $item->tampil];
        foreach ($kosong as $kol => $v) {
            if ($kol === 'id' || $kol === 'tampil') continue;
            if (str_ends_with($kol, '_url')) {
                $asli = substr($kol, 0, -4);
                $d[$kol] = $item->{$asli} ? \Illuminate\Support\Facades\Storage::url($item->{$asli}) : null;
            } else {
                $nilai = $item->{$kol};
                $d[$kol] = $nilai instanceof \DateTimeInterface ? $nilai->format('Y-m-d') : ($nilai ?? '');
            }
        }
        return $d;
    };
    $ids = $items->pluck('id')->all();
    $bisaDiurutkan = ! ($def['urut_otomatis'] ?? false);
@endphp

<div x-data="formKonten(@js($kosong), @js($awal), @js($errors->any()))">

<nav class="text-sm text-gray-600 mb-3" aria-label="Breadcrumb">
    <a href="{{ route('konten.index') }}" class="hover:text-gray-900 underline-offset-2 hover:underline">Konten Website</a>
    <span aria-hidden="true">/</span> <span class="text-gray-900">{{ $def['judul'] }}</span>
</nav>

@include('konten._flash')

<div class="flex flex-wrap items-start justify-between gap-3 mb-4">
    <p class="text-sm text-gray-700 max-w-2xl">
        {{ $def['bantuan'] ?? 'Item yang disembunyikan tidak tampil di website. Urutan di tabel ini sama dengan urutan di website.' }}
    </p>
    @if($bolehTambah)
    <button type="button" @click="bukaTambah()"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-sm font-medium">
        <i data-feather="plus" class="w-4 h-4"></i> Tambah {{ $def['satuan'] }}
    </button>
    @endif
</div>

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
    <table class="tabel-hp w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 text-left">
            <tr>
                @if($bisaDiurutkan)<th class="px-4 py-3 w-24">Urutan</th>@endif
                @if($kolomGambar)<th class="px-4 py-3 w-20">Gambar</th>@endif
                <th class="px-4 py-3">{{ $def['kolom'][array_key_first($def['kolom'])]['label'] }}</th>
                <th class="px-4 py-3 w-28">Status</th>
                @if($bolehUbah || $bolehHapus)<th class="px-4 py-3 w-28 text-right">Aksi</th>@endif
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
        @forelse($items as $i => $item)
            <tr class="align-top hover:bg-gray-50">
                @if($bisaDiurutkan)
                <td class="px-4 py-3 whitespace-nowrap">
                    @if($bolehUbah)
                    <div class="flex items-center gap-1">
                        @foreach(['naik' => -1, 'turun' => 1] as $arah => $geser)
                            @php $tujuan = $i + $geser; @endphp
                            @if($tujuan >= 0 && $tujuan < count($ids))
                                @php $baru = $ids; [$baru[$i], $baru[$tujuan]] = [$baru[$tujuan], $baru[$i]]; @endphp
                                <form method="POST" action="{{ route('konten.daftar.urutan', $jenis) }}">
                                    @csrf
                                    @foreach($baru as $id)<input type="hidden" name="ids[]" value="{{ $id }}">@endforeach
                                    <button class="p-1.5 rounded text-gray-600 hover:text-gray-900 hover:bg-gray-100" title="Pindah {{ $arah }}" aria-label="Pindah {{ $arah }}">
                                        <i data-feather="{{ $arah === 'naik' ? 'arrow-up' : 'arrow-down' }}" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            @else
                                <span class="w-7"></span>
                            @endif
                        @endforeach
                    </div>
                    @else
                    {{ $i + 1 }}
                    @endif
                </td>
                @endif
                @if($kolomGambar)
                <td class="px-4 py-3">
                    @php $g = $item->{$kolomGambar[0]}; @endphp
                    @if($g)
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($g) }}" alt="" class="w-14 h-14 object-cover rounded-lg border border-gray-200" loading="lazy">
                    @else
                    <span class="text-xs text-gray-400">Tidak ada</span>
                    @endif
                </td>
                @endif
                <td class="px-4 py-3">
                    <div class="font-medium text-gray-900">
                        {{ $item->{$kolomJudul} }}
                    </div>
                    @php
                        $kolomDwi = array_keys(array_filter($def['kolom'], fn ($k) => str_starts_with($k['tipe'], 'dwibahasa')));
                        $enKosong = collect($kolomDwi)->filter(fn ($k) => filled($item->{"{$k}_id"}) && blank($item->{"{$k}_en"}))->isNotEmpty();
                    @endphp
                    @if($jenis === 'event')
                    <div class="text-gray-600 mt-0.5">{{ $item->tanggalTeks('id') }}</div>
                    @endif
                    @if($enKosong)
                    <div class="text-xs text-gray-500 mt-0.5">English belum diisi (memakai teks Indonesia)</div>
                    @endif
                </td>
                <td class="px-4 py-3">
                    <span class="inline-block px-2 py-0.5 rounded-full text-xs font-medium {{ $item->tampil ? 'bg-green-50 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                        {{ $item->tampil ? 'Tampil' : 'Disembunyikan' }}
                    </span>
                    @if($jenis === 'event' && ! $item->akanDatang())
                    <div class="text-xs text-gray-600 mt-1">Sudah lewat</div>
                    @endif
                </td>
                @if($bolehUbah || $bolehHapus)
                <td class="sel-aksi px-4 py-3 text-right whitespace-nowrap">
                    @if($bolehUbah)
                    <button type="button" class="p-1.5 rounded text-gray-600 hover:text-gray-900 hover:bg-gray-100" title="Ubah" aria-label="Ubah"
                            @click="bukaUbah(@js($dataBaris($item)))">
                        <i data-feather="edit-2" class="w-4 h-4"></i>
                    </button>
                    @endif
                    @if($bolehHapus)
                    <form method="POST" action="{{ route('konten.daftar.destroy', [$jenis, $item->id]) }}" class="inline"
                          data-konfirmasi-judul="Hapus {{ $def['satuan'] }} ini?" data-konfirmasi="{{ \Illuminate\Support\Str::limit($item->{$kolomJudul}, 80) }} akan dihapus dari website.">
                        @csrf @method('DELETE')
                        <button class="p-1.5 rounded text-gray-500 hover:text-red-700 hover:bg-red-50" title="Hapus" aria-label="Hapus">
                            <i data-feather="trash-2" class="w-4 h-4"></i>
                        </button>
                    </form>
                    @endif
                </td>
                @endif
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-4 py-12 text-center text-gray-600">
                    Belum ada {{ $def['satuan'] }}. Bagian ini tidak tampil di website sampai ada isinya.
                    @if($bolehTambah)<br>Klik <strong>Tambah {{ $def['satuan'] }}</strong> untuk mulai.@endif
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

{{-- MODAL TAMBAH / UBAH --}}
<div x-show="terbuka" x-cloak class="fixed inset-0 z-50 flex items-start sm:items-center justify-center bg-black/40 p-4 overflow-y-auto"
     @keydown.escape.window="terbuka = false" role="dialog" aria-modal="true" aria-labelledby="judul-modal">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-3xl" @click.outside="terbuka = false">
        <form method="POST" enctype="multipart/form-data" @submit="menyimpan = true"
              :action="form.id ? '{{ route('konten.daftar.index', $jenis) }}/' + form.id : '{{ route('konten.daftar.store', $jenis) }}'">
            @csrf
            <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>
            <input type="hidden" name="_item_id" :value="form.id">

            <div class="px-5 py-4 border-b flex items-center justify-between">
                <h3 id="judul-modal" class="font-semibold text-gray-900"
                    x-text="form.id ? 'Ubah {{ $def['satuan'] }}' : 'Tambah {{ $def['satuan'] }}'"></h3>
                <button type="button" @click="terbuka = false" class="p-1 rounded text-gray-500 hover:text-gray-900" aria-label="Tutup">
                    <i data-feather="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="p-5 space-y-5 text-sm max-h-[70vh] overflow-y-auto">
                @if($errors->any())
                <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-800" role="alert">
                    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
                @endif

                @foreach($def['kolom'] as $nama => $k)
                    @include('konten._isian', ['nama' => $nama, 'k' => $k])
                @endforeach

                <label class="flex items-center gap-2">
                    <input type="checkbox" name="tampil" value="1" x-model="form.tampil" class="rounded border-gray-400">
                    <span class="text-gray-800">Tampilkan di website</span>
                </label>
            </div>

            <div class="px-5 py-4 border-t flex justify-end gap-2">
                <button type="button" @click="terbuka = false" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-800 hover:bg-gray-50">Batal</button>
                <button class="px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white font-medium disabled:opacity-60"
                        :disabled="menyimpan" x-text="menyimpan ? 'Menyimpan...' : 'Simpan'"></button>
            </div>
        </form>
    </div>
</div>

</div>

@push('scripts')
<script>
function formKonten(kosong, awal, adaError) {
    return {
        terbuka: adaError,
        menyimpan: false,
        form: { ...awal },
        pratinjau: {},
        bukaTambah() { this.form = { ...kosong }; this.pratinjau = {}; this.terbuka = true; },
        bukaUbah(data) { this.form = { ...kosong, ...data }; this.pratinjau = {}; this.terbuka = true; },
        pilihGambar(kolom, event) {
            const file = event.target.files[0];
            this.pratinjau[kolom] = file ? URL.createObjectURL(file) : null;
        },
    };
}
</script>
@endpush

@endsection
