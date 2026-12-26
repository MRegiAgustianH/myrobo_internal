@extends('layouts.app')

@section('header')
Data Aset
@endsection

@section('content')

@php
    $rupiah = fn ($v) => 'Rp ' . number_format((int) $v, 0, ',', '.');
    $bolehTambah = user_can('aset', 'create');
    $bolehUbah   = user_can('aset', 'update');
    $bolehHapus  = user_can('aset', 'delete');
    $warnaKondisi = [
        'baik'         => 'bg-green-50 text-green-700',
        'rusak' => 'bg-red-50 text-red-700',
    ];
    // Data awal modal: dibuka ulang otomatis bila validasi gagal
    $formAwal = [
        'id'              => old('_aset_id'),
        'kode_aset'       => old('kode_aset', ''),
        'kategori'        => old('kategori', ''),
        'nama'            => old('nama', ''),
        'spesifikasi'     => old('spesifikasi', ''),
        'tahun_pembelian' => old('tahun_pembelian', now()->year),
        'harga'           => old('harga', ''),
        'kondisi'         => old('kondisi', 'baik'),
        'jumlah'          => old('jumlah', 1),
        'keterangan'      => old('keterangan', ''),
        'cabang_id'       => old('cabang_id', auth()->user()->cabang_id),
    ];
@endphp

<div x-data="formAset(@js($formAwal), @js($errors->any()))">

@if(session('success'))
<div class="mb-4 p-3 rounded-xl bg-green-50 text-green-700 border border-green-200 text-sm">{{ session('success') }}</div>
@endif

{{-- RINGKASAN --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <x-stat-card label="Jenis aset" :value="number_format($ringkasan->item, 0, ',', '.')" icon="box" />
    <x-stat-card label="Total unit" :value="number_format($ringkasan->unit, 0, ',', '.')" icon="layers" />
    <x-stat-card label="Total nilai aset" :value="$rupiah($ringkasan->nilai)" icon="dollar-sign" />
    <x-stat-card label="Unit rusak" :value="number_format($ringkasan->unit_rusak, 0, ',', '.')" icon="tool"
        :value-class="$ringkasan->unit_rusak > 0 ? 'text-red-600' : 'text-gray-900'" />
</div>

{{-- FILTER + TOMBOL --}}
<form method="GET" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 mb-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <div class="lg:col-span-2">
            <label class="block text-xs font-medium text-gray-600 mb-1">Cari</label>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Kode, nama, atau spesifikasi"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Kategori</label>
            <select name="kategori" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">Semua kategori</option>
                @foreach($kategoriList as $k)
                <option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $k }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Kondisi</label>
            <select name="kondisi" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">Semua kondisi</option>
                @foreach(\App\Models\Aset::KONDISI as $kode => $label)
                <option value="{{ $kode }}" @selected(request('kondisi') === $kode)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        @if($cabangs->isNotEmpty())
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Cabang</label>
            <select name="cabang_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">Semua cabang</option>
                @foreach($cabangs as $c)
                <option value="{{ $c->id }}" @selected((string) request('cabang_id') === (string) $c->id)>{{ $c->nama_cabang }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="flex gap-2">
            <button class="bg-gray-900 hover:bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium">Terapkan</button>
            <a href="{{ route('aset.index') }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg text-sm">Reset</a>
        </div>
    </div>
</form>

@if($bolehTambah)
<div class="flex justify-end mb-3">
    <button type="button" @click="bukaTambah()"
            class="inline-flex items-center gap-2 bg-gray-900 hover:bg-gray-800 text-white px-4 py-2.5 rounded-lg text-sm font-medium">
        <i data-feather="plus" class="w-4 h-4"></i> Tambah aset
    </button>
</div>
@endif

{{-- TABEL --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
    <table class="tabel-hp w-full text-sm min-w-[960px]">
        <thead class="bg-gray-50 border-b text-xs uppercase tracking-wider text-gray-600">
            <tr>
                <th class="px-4 py-3 text-left">Kode aset</th>
                <th class="px-4 py-3 text-left">Kategori</th>
                <th class="px-4 py-3 text-left">Nama & spesifikasi</th>
                <th class="px-4 py-3 text-center">Tahun beli</th>
                <th class="px-4 py-3 text-right">Harga</th>
                <th class="px-4 py-3 text-left">Kondisi</th>
                <th class="px-4 py-3 text-right">Jumlah</th>
                <th class="px-4 py-3 text-right">Total harga</th>
                @if($bolehUbah || $bolehHapus)
                <th class="px-4 py-3 text-right">Aksi</th>
                @endif
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
        @forelse($asets as $a)
            <tr class="align-top hover:bg-gray-50">
                <td class="px-4 py-3 font-mono text-xs text-gray-700 whitespace-nowrap">
                    {{ $a->kode_aset }}
                    @if($cabangs->isNotEmpty())
                    <div class="font-sans text-gray-400 mt-0.5">{{ $a->cabang?->nama_cabang ?? '—' }}</div>
                    @endif
                </td>
                <td class="px-4 py-3 text-gray-700">{{ $a->kategori }}</td>
                <td class="px-4 py-3">
                    <div class="font-medium text-gray-900">{{ $a->nama }}</div>
                    @if($a->spesifikasi)
                    <div class="text-xs text-gray-500 mt-0.5 whitespace-pre-line">{{ \Illuminate\Support\Str::limit($a->spesifikasi, 160) }}</div>
                    @endif
                </td>
                <td class="px-4 py-3 text-center tabular-nums text-gray-700">{{ $a->tahun_pembelian ?? '—' }}</td>
                <td class="px-4 py-3 text-right tabular-nums text-gray-700 whitespace-nowrap">{{ $rupiah($a->harga) }}</td>
                <td class="px-4 py-3">
                    <span class="inline-block px-2 py-0.5 rounded-full text-xs font-medium whitespace-nowrap {{ $warnaKondisi[$a->kondisi] ?? '' }}">
                        {{ $a->label_kondisi }}
                    </span>
                </td>
                <td class="px-4 py-3 text-right tabular-nums text-gray-700">{{ number_format($a->jumlah, 0, ',', '.') }}</td>
                <td class="px-4 py-3 text-right tabular-nums font-semibold text-gray-900 whitespace-nowrap">{{ $rupiah($a->total_harga) }}</td>
                @if($bolehUbah || $bolehHapus)
                <td class="sel-aksi px-4 py-3 text-right whitespace-nowrap">
                    @if($bolehUbah)
                    <button type="button" class="text-gray-600 hover:text-gray-900 p-1" title="Ubah"
                            @click="bukaUbah(@js([
                                'id' => $a->id, 'kode_aset' => $a->kode_aset, 'kategori' => $a->kategori, 'nama' => $a->nama,
                                'spesifikasi' => $a->spesifikasi, 'tahun_pembelian' => $a->tahun_pembelian, 'harga' => $a->harga,
                                'kondisi' => $a->kondisi, 'jumlah' => $a->jumlah, 'keterangan' => $a->keterangan, 'cabang_id' => $a->cabang_id,
                            ]))">
                        <i data-feather="edit-2" class="w-4 h-4"></i>
                    </button>
                    @endif
                    @if($bolehHapus)
                    <form method="POST" action="{{ route('aset.destroy', $a) }}" class="inline"
                          data-konfirmasi-judul="Hapus aset {{ $a->kode_aset }}?" data-konfirmasi="Data aset dihapus permanen. Tindakan ini tercatat di log aktivitas.">
                        @csrf @method('DELETE')
                        <button class="text-gray-500 hover:text-red-600 p-1" title="Hapus"><i data-feather="trash-2" class="w-4 h-4"></i></button>
                    </form>
                    @endif
                </td>
                @endif
            </tr>
        @empty
            <tr>
                <td colspan="9" class="px-4 py-12 text-center text-gray-500">
                    @if(request()->hasAny(['q', 'kategori', 'kondisi', 'cabang_id']))
                        Tidak ada aset yang cocok dengan filter ini.
                    @else
                        Belum ada data aset.@if($bolehTambah) Klik <strong>Tambah aset</strong> untuk mulai mencatat.@endif
                    @endif
                </td>
            </tr>
        @endforelse
        </tbody>
        @if($asets->total() > 0)
        <tfoot class="border-t bg-gray-50 text-sm">
            <tr>
                <td colspan="6" class="px-4 py-3 text-right text-gray-600">Total semua aset{{ request()->hasAny(['q', 'kategori', 'kondisi']) ? ' (tanpa filter)' : '' }}</td>
                <td class="px-4 py-3 text-right tabular-nums font-semibold">{{ number_format($ringkasan->unit, 0, ',', '.') }}</td>
                <td class="px-4 py-3 text-right tabular-nums font-semibold whitespace-nowrap">{{ $rupiah($ringkasan->nilai) }}</td>
                @if($bolehUbah || $bolehHapus)<td></td>@endif
            </tr>
        </tfoot>
        @endif
    </table>
</div>

<div class="mt-4">{{ $asets->links() }}</div>

{{-- MODAL TAMBAH / UBAH --}}
<div x-show="terbuka" x-cloak class="fixed inset-0 z-50 flex items-start sm:items-center justify-center bg-black/40 p-4 overflow-y-auto"
     @keydown.escape.window="terbuka = false">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl" @click.outside="terbuka = false">
        <form method="POST" :action="form.id ? '{{ url('internal/aset') }}/' + form.id : '{{ route('aset.store') }}'">
            @csrf
            <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>
            <input type="hidden" name="_aset_id" :value="form.id">

            <div class="px-5 py-4 border-b flex items-center justify-between">
                <h3 class="font-semibold text-gray-900" x-text="form.id ? 'Ubah aset' : 'Tambah aset'"></h3>
                <button type="button" @click="terbuka = false" class="text-gray-400 hover:text-gray-700"><i data-feather="x" class="w-5 h-5"></i></button>
            </div>

            <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                @if($errors->any())
                <div class="sm:col-span-2 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700">
                    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
                @endif

                <div>
                    <label class="block font-medium text-gray-700 mb-1">Kode aset</label>
                    <input type="text" name="kode_aset" x-model="form.kode_aset" maxlength="50"
                           :placeholder="form.id ? '' : 'Otomatis: {{ $kodeSaran }}'"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 font-mono">
                    <p class="text-xs text-gray-500 mt-1" x-show="!form.id">Kosongkan untuk dibuat otomatis.</p>
                </div>
                <div>
                    <label class="block font-medium text-gray-700 mb-1">Kategori aset <span class="text-red-500">*</span></label>
                    <input type="text" name="kategori" x-model="form.kategori" list="daftar-kategori" required maxlength="100"
                           placeholder="mis. Kit Robotik, Elektronik, Furnitur"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    <datalist id="daftar-kategori">
                        @foreach($kategoriList as $k)<option value="{{ $k }}">@endforeach
                    </datalist>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-medium text-gray-700 mb-1">Nama aset <span class="text-red-500">*</span></label>
                    <input type="text" name="nama" x-model="form.nama" required maxlength="255"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-medium text-gray-700 mb-1">Spesifikasi</label>
                    <textarea name="spesifikasi" x-model="form.spesifikasi" rows="2" maxlength="2000"
                              placeholder="Merek, tipe, ukuran, nomor seri…"
                              class="w-full border border-gray-300 rounded-lg px-3 py-2"></textarea>
                </div>
                <div>
                    <label class="block font-medium text-gray-700 mb-1">Tahun pembelian</label>
                    <input type="number" name="tahun_pembelian" x-model="form.tahun_pembelian" min="1980" max="{{ now()->year + 1 }}"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-gray-700 mb-1">Kondisi fisik <span class="text-red-500">*</span></label>
                    <select name="kondisi" x-model="form.kondisi" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        @foreach(\App\Models\Aset::KONDISI as $kode => $label)
                        <option value="{{ $kode }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-gray-700 mb-1">Harga per unit (Rp) <span class="text-red-500">*</span></label>
                    <input type="number" name="harga" x-model.number="form.harga" min="0" step="1" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 tabular-nums">
                </div>
                <div>
                    <label class="block font-medium text-gray-700 mb-1">Jumlah <span class="text-red-500">*</span></label>
                    <input type="number" name="jumlah" x-model.number="form.jumlah" min="1" step="1" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 tabular-nums">
                </div>
                <div class="sm:col-span-2 flex items-center justify-between rounded-lg bg-gray-50 border border-gray-200 px-4 py-3">
                    <span class="text-gray-600">Total harga</span>
                    <span class="font-semibold text-gray-900 tabular-nums" x-text="totalHarga()"></span>
                </div>
                @if($cabangs->isNotEmpty())
                <div>
                    <label class="block font-medium text-gray-700 mb-1">Cabang</label>
                    <select name="cabang_id" x-model="form.cabang_id" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <option value="">— Tanpa cabang (pusat) —</option>
                        @foreach($cabangs as $c)
                        <option value="{{ $c->id }}">{{ $c->nama_cabang }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="{{ $cabangs->isNotEmpty() ? '' : 'sm:col-span-2' }}">
                    <label class="block font-medium text-gray-700 mb-1">Keterangan</label>
                    <input type="text" name="keterangan" x-model="form.keterangan" maxlength="500"
                           placeholder="mis. lokasi penyimpanan"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
            </div>

            <div class="px-5 py-4 border-t flex justify-end gap-2">
                <button type="button" @click="terbuka = false" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50">Batal</button>
                <button class="px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white font-medium">Simpan</button>
            </div>
        </form>
    </div>
</div>

</div>

@push('scripts')
<script>
function formAset(awal, adaError) {
    const kosong = {
        id: null, kode_aset: '', kategori: '', nama: '', spesifikasi: '', tahun_pembelian: {{ now()->year }},
        harga: '', kondisi: 'baik', jumlah: 1, keterangan: '', cabang_id: @js(auth()->user()->cabang_id),
    };
    return {
        terbuka: adaError,
        form: { ...awal },
        bukaTambah() { this.form = { ...kosong }; this.terbuka = true; },
        bukaUbah(data) { this.form = { ...kosong, ...data }; this.terbuka = true; },
        totalHarga() {
            const total = (Number(this.form.harga) || 0) * (Number(this.form.jumlah) || 0);
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(total);
        },
    };
}
</script>
@endpush

@endsection
