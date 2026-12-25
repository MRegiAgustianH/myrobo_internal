@extends('layouts.app')

@section('header')
Konten Website · {{ $k->exists ? 'Ubah kompetisi' : 'Tambah kompetisi' }}
@endsection

@section('content')
@php
    $kelasInput = 'w-full border border-gray-300 rounded-lg px-3 py-2 focus:border-gray-900 focus:ring-gray-900';
    $bolehUbah = user_can('konten-website', $k->exists ? 'update' : 'create');
@endphp

<nav class="text-sm text-gray-600 mb-3" aria-label="Breadcrumb">
    <a href="{{ route('konten.index') }}" class="hover:text-gray-900 hover:underline">Konten Website</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('konten.kompetisi.index') }}" class="hover:text-gray-900 hover:underline">Kompetisi & Prestasi</a>
    <span aria-hidden="true">/</span> <span class="text-gray-900">{{ $k->exists ? $k->nama_id : 'Tambah' }}</span>
</nav>

@include('konten._flash')

<div class="grid grid-cols-1 xl:grid-cols-5 gap-6">

{{-- DATA KOMPETISI --}}
<form method="POST" enctype="multipart/form-data" x-data="{ menyimpan: false, pratinjau: null }" @submit="menyimpan = true"
      action="{{ $k->exists ? route('konten.kompetisi.update', $k) : route('konten.kompetisi.store') }}"
      class="xl:col-span-3 bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-5 text-sm">
    @csrf
    @if($k->exists) @method('PUT') @endif
    <h2 class="font-semibold text-gray-900 text-base">Data kompetisi</h2>

    <fieldset>
        <legend class="font-medium text-gray-800 mb-1">Nama kompetisi <span class="text-red-700" aria-hidden="true">*</span></legend>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
                <label for="nama_id" class="block text-xs text-gray-600 mb-1">Indonesia</label>
                <input id="nama_id" name="nama_id" value="{{ old('nama_id', $k->nama_id) }}" required maxlength="255" class="{{ $kelasInput }}" placeholder="mis. CROC 2026">
            </div>
            <div>
                <label for="nama_en" class="block text-xs text-gray-600 mb-1">English (opsional)</label>
                <input id="nama_en" name="nama_en" value="{{ old('nama_en', $k->nama_en) }}" maxlength="255" class="{{ $kelasInput }}" placeholder="Kosong = memakai teks Indonesia">
            </div>
        </div>
    </fieldset>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div>
            <label for="tanggal" class="block font-medium text-gray-800 mb-1">Tanggal</label>
            <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', $k->tanggal?->format('Y-m-d')) }}" class="{{ $kelasInput }}">
        </div>
        <div>
            <label for="lokasi" class="block font-medium text-gray-800 mb-1">Lokasi</label>
            <input id="lokasi" name="lokasi" value="{{ old('lokasi', $k->lokasi) }}" maxlength="255" class="{{ $kelasInput }}" placeholder="mis. Itenas Bandung">
        </div>
    </div>

    <fieldset>
        <legend class="font-medium text-gray-800 mb-1">Deskripsi</legend>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
                <label for="deskripsi_id" class="block text-xs text-gray-600 mb-1">Indonesia</label>
                <textarea id="deskripsi_id" name="deskripsi_id" rows="5" class="{{ $kelasInput }}">{{ old('deskripsi_id', $k->deskripsi_id) }}</textarea>
            </div>
            <div>
                <label for="deskripsi_en" class="block text-xs text-gray-600 mb-1">English (opsional)</label>
                <textarea id="deskripsi_en" name="deskripsi_en" rows="5" class="{{ $kelasInput }}" placeholder="Kosong = memakai teks Indonesia">{{ old('deskripsi_en', $k->deskripsi_en) }}</textarea>
            </div>
        </div>
    </fieldset>

    <div>
        <label for="sampul" class="block font-medium text-gray-800 mb-1">Foto sampul</label>
        <div class="flex items-start gap-4">
            <template x-if="pratinjau || {{ $k->sampul ? 'true' : 'false' }}">
                <img :src="pratinjau || @js($k->sampul ? \Illuminate\Support\Facades\Storage::url($k->sampul) : '')" alt="Pratinjau sampul" class="w-32 h-20 object-cover rounded-lg border border-gray-200">
            </template>
            <div class="flex-1">
                <input id="sampul" type="file" name="sampul" accept="image/jpeg,image/png,image/webp"
                       @change="pratinjau = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                       class="block w-full text-sm text-gray-700 file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border file:border-gray-300 file:bg-white hover:file:bg-gray-50">
                <p class="text-xs text-gray-600 mt-1">JPG, PNG, atau WebP, maksimal 10 MB.</p>
            </div>
        </div>
    </div>

    <div>
        <label for="slug" class="block font-medium text-gray-800 mb-1">Alamat halaman</label>
        <div class="flex items-center gap-1">
            <span class="text-gray-600 whitespace-nowrap">{{ url('/') }}/kompetisi/</span>
            <input id="slug" name="slug" value="{{ old('slug', $k->slug) }}" maxlength="120" class="{{ $kelasInput }}" placeholder="dibuat otomatis dari nama">
        </div>
    </div>

    <div class="flex flex-wrap gap-6">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="tampil" value="1" @checked(old('tampil', $k->tampil ?? true)) class="rounded border-gray-400">
            <span class="text-gray-800">Tampilkan di website</span>
        </label>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="di_beranda" value="1" @checked(old('di_beranda', $k->di_beranda)) class="rounded border-gray-400">
            <span class="text-gray-800">Tampil di beranda (prestasi terbaru)</span>
        </label>
    </div>

    @if($bolehUbah)
    <div class="flex justify-end gap-2 pt-2 border-t">
        <a href="{{ route('konten.kompetisi.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-800 hover:bg-gray-50">Kembali</a>
        <button class="px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white font-medium disabled:opacity-60"
                :disabled="menyimpan" x-text="menyimpan ? 'Menyimpan...' : 'Simpan'">Simpan</button>
    </div>
    @endif
</form>

{{-- GALERI & JUARA (setelah kompetisi tersimpan) --}}
<div class="xl:col-span-2 space-y-6">
    @if(! $k->exists)
    <div class="bg-white rounded-xl border border-dashed border-gray-300 p-5 text-sm text-gray-700">
        Simpan data kompetisi dulu. Setelah itu Anda bisa menambah galeri foto dan daftar juara di sini.
    </div>
    @else
    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 text-sm" aria-labelledby="judul-juara">
        <h2 id="judul-juara" class="font-semibold text-gray-900 text-base mb-3">Daftar juara</h2>
        <ul class="divide-y divide-gray-100 mb-4">
            @forelse($k->juara as $j)
            <li class="py-2 flex items-center justify-between gap-3">
                <div>
                    <p class="font-medium text-gray-900">{{ $j->nama }}</p>
                    <p class="text-xs text-gray-600">{{ collect([$j->peringkat, $j->kategori_id])->filter()->implode(', ') }}</p>
                </div>
                <form method="POST" action="{{ route('konten.kompetisi.juara.destroy', [$k, $j->id]) }}"
                      data-konfirmasi-judul="Hapus juara ini?" data-konfirmasi="{{ $j->nama }} dihapus dari daftar juara.">
                    @csrf @method('DELETE')
                    <button class="p-1.5 rounded text-gray-500 hover:text-red-700 hover:bg-red-50" aria-label="Hapus {{ $j->nama }}">
                        <i data-feather="trash-2" class="w-4 h-4"></i>
                    </button>
                </form>
            </li>
            @empty
            <li class="py-2 text-gray-600">Belum ada juara.</li>
            @endforelse
        </ul>
        <form method="POST" enctype="multipart/form-data" action="{{ route('konten.kompetisi.juara.store', $k) }}" class="space-y-3 border-t pt-4">
            @csrf
            <p class="font-medium text-gray-800">Tambah juara</p>
            <div>
                <label for="j-nama" class="block text-xs text-gray-600 mb-1">Nama siswa *</label>
                <input id="j-nama" name="nama" required maxlength="255" class="{{ $kelasInput }}">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="j-peringkat" class="block text-xs text-gray-600 mb-1">Peringkat</label>
                    <input id="j-peringkat" name="peringkat" maxlength="60" class="{{ $kelasInput }}" placeholder="mis. Juara 3">
                </div>
                <div>
                    <label for="j-kategori" class="block text-xs text-gray-600 mb-1">Kategori</label>
                    <input id="j-kategori" name="kategori_id" maxlength="255" class="{{ $kelasInput }}" placeholder="mis. Fast Build Expert">
                </div>
            </div>
            <div>
                <label for="j-foto" class="block text-xs text-gray-600 mb-1">Foto (opsional, dengan izin orang tua)</label>
                <input id="j-foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-700">
            </div>
            <button class="px-4 py-2 rounded-lg border border-gray-300 text-gray-900 hover:bg-gray-50 font-medium">Tambah juara</button>
        </form>
    </section>

    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 text-sm" aria-labelledby="judul-galeri">
        <h2 id="judul-galeri" class="font-semibold text-gray-900 text-base mb-3">Galeri foto</h2>
        @if($k->foto->isEmpty())
        <p class="text-gray-600 mb-4">Belum ada foto.</p>
        @else
        <div class="grid grid-cols-3 gap-2 mb-4">
            @foreach($k->foto as $f)
            <div class="relative group">
                <img src="{{ \Illuminate\Support\Facades\Storage::url($f->path) }}" alt="{{ $f->keterangan_id ?? 'Foto kompetisi' }}" loading="lazy"
                     class="w-full aspect-square object-cover rounded-lg border border-gray-200">
                <form method="POST" action="{{ route('konten.kompetisi.foto.destroy', [$k, $f->id]) }}" class="absolute top-1 right-1"
                      data-konfirmasi-judul="Hapus foto ini?" data-konfirmasi="Foto dihapus dari galeri.">
                    @csrf @method('DELETE')
                    <button class="p-1.5 rounded bg-white/90 text-gray-700 hover:text-red-700 shadow" aria-label="Hapus foto">
                        <i data-feather="trash-2" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>
            @endforeach
        </div>
        @endif
        <form method="POST" enctype="multipart/form-data" action="{{ route('konten.kompetisi.foto.store', $k) }}" class="space-y-3 border-t pt-4"
              x-data="{ menyimpan: false }" @submit="menyimpan = true">
            @csrf
            <label for="foto-galeri" class="block font-medium text-gray-800">Tambah foto (bisa pilih beberapa sekaligus, maks. 10)</label>
            <input id="foto-galeri" type="file" name="foto[]" multiple required accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-700">
            <button class="px-4 py-2 rounded-lg border border-gray-300 text-gray-900 hover:bg-gray-50 font-medium disabled:opacity-60"
                    :disabled="menyimpan" x-text="menyimpan ? 'Mengunggah...' : 'Unggah foto'">Unggah foto</button>
        </form>
    </section>
    @endif
</div>

</div>
@endsection
