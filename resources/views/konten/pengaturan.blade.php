@extends('layouts.app')

@section('header')
Konten Website · Pengaturan
@endsection

@section('content')
@php
    $kelasInput = 'w-full border border-gray-300 rounded-lg px-3 py-2 focus:border-gray-900 focus:ring-gray-900';
    $nilai = fn (string $kunci) => old($kunci, $p[$kunci] ?? '');
    $dwi = [
        'wa_pesan'   => ['Pesan pembuka WhatsApp', 'textarea', 'Halo MyRobo, saya ingin mencoba kelas gratis untuk anak saya.'],
        'hero_judul' => ['Judul utama beranda', 'input', ''],
        'hero_sub'   => ['Kalimat pendukung di bawah judul', 'textarea', ''],
        'hero_cta'   => ['Teks tombol utama', 'input', 'Coba Kelas Gratis'],
        'seo_judul'  => ['Judul di hasil pencarian Google (maks. 70 huruf)', 'input', ''],
        'seo_deskripsi' => ['Deskripsi di hasil pencarian Google (maks. 170 huruf)', 'textarea', ''],
    ];
@endphp

<nav class="text-sm text-gray-600 mb-3" aria-label="Breadcrumb">
    <a href="{{ route('konten.index') }}" class="hover:text-gray-900 hover:underline">Konten Website</a>
    <span aria-hidden="true">/</span> <span class="text-gray-900">Pengaturan</span>
</nav>

@include('konten._flash')

<form method="POST" enctype="multipart/form-data" action="{{ route('konten.pengaturan.update') }}"
      x-data="{ menyimpan: false }" @submit="menyimpan = true" class="space-y-6 text-sm max-w-4xl">
    @csrf @method('PUT')

    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4" aria-labelledby="judul-wa">
        <h2 id="judul-wa" class="font-semibold text-gray-900 text-base">WhatsApp admin</h2>
        <p class="text-gray-700">Semua tombol "Coba Kelas Gratis" di website membuka chat WhatsApp ke nomor ini. Tanpa nomor, tombolnya tidak tampil.</p>
        <div class="max-w-sm">
            <label for="wa_nomor" class="block font-medium text-gray-800 mb-1">Nomor WhatsApp</label>
            <input id="wa_nomor" name="wa_nomor" value="{{ $nilai('wa_nomor') }}" inputmode="tel" class="{{ $kelasInput }}" placeholder="mis. 0812-3456-7890">
        </div>
    </section>

    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-5" aria-labelledby="judul-teks">
        <h2 id="judul-teks" class="font-semibold text-gray-900 text-base">Teks beranda, WhatsApp, dan Google</h2>
        @foreach($dwi as $kunci => [$label, $jenisIsian, $contoh])
        <fieldset>
            <legend class="font-medium text-gray-800 mb-1">{{ $label }}</legend>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach(['id' => 'Indonesia', 'en' => 'English (opsional)'] as $bahasa => $labelBahasa)
                <div>
                    <label for="{{ $kunci }}_{{ $bahasa }}" class="block text-xs text-gray-600 mb-1">{{ $labelBahasa }}</label>
                    @if($jenisIsian === 'textarea')
                    <textarea id="{{ $kunci }}_{{ $bahasa }}" name="{{ $kunci }}_{{ $bahasa }}" rows="3" class="{{ $kelasInput }}"
                              placeholder="{{ $bahasa === 'id' ? $contoh : 'Kosong = memakai teks Indonesia' }}">{{ $nilai("{$kunci}_{$bahasa}") }}</textarea>
                    @else
                    <input id="{{ $kunci }}_{{ $bahasa }}" name="{{ $kunci }}_{{ $bahasa }}" value="{{ $nilai("{$kunci}_{$bahasa}") }}" class="{{ $kelasInput }}"
                           placeholder="{{ $bahasa === 'id' ? $contoh : 'Kosong = memakai teks Indonesia' }}">
                    @endif
                </div>
                @endforeach
            </div>
        </fieldset>
        @endforeach
    </section>

    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4" aria-labelledby="judul-kontak">
        <h2 id="judul-kontak" class="font-semibold text-gray-900 text-base">Kontak dan media sosial</h2>
        <p class="text-gray-700">Hanya yang diisi yang tampil di bagian bawah website.</p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach(['instagram' => 'Link Instagram', 'tiktok' => 'Link TikTok', 'youtube' => 'Link YouTube', 'facebook' => 'Link Facebook'] as $kunci => $label)
            <div>
                <label for="{{ $kunci }}" class="block font-medium text-gray-800 mb-1">{{ $label }}</label>
                <input id="{{ $kunci }}" type="url" name="{{ $kunci }}" value="{{ $nilai($kunci) }}" class="{{ $kelasInput }}" placeholder="https://">
            </div>
            @endforeach
            <div>
                <label for="email" class="block font-medium text-gray-800 mb-1">Email</label>
                <input id="email" type="email" name="email" value="{{ $nilai('email') }}" class="{{ $kelasInput }}">
            </div>
            <div class="md:col-span-2">
                <label for="alamat" class="block font-medium text-gray-800 mb-1">Alamat kantor</label>
                <textarea id="alamat" name="alamat" rows="2" class="{{ $kelasInput }}">{{ $nilai('alamat') }}</textarea>
            </div>
        </div>
    </section>

    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3" aria-labelledby="judul-og">
        <h2 id="judul-og" class="font-semibold text-gray-900 text-base">Gambar pratinjau link</h2>
        <p class="text-gray-700">Tampil saat link website dibagikan di WhatsApp atau Instagram. Ukuran ideal 1200 × 630 piksel.</p>
        @if(! empty($p['og_gambar']))
        <img src="{{ \Illuminate\Support\Facades\Storage::url($p['og_gambar']) }}" alt="Gambar pratinjau link saat ini" class="w-60 rounded-lg border border-gray-200">
        @endif
        <input type="file" name="og_gambar" accept="image/jpeg,image/png,image/webp" aria-label="Unggah gambar pratinjau link" class="block w-full text-sm text-gray-700">
    </section>

    <div class="flex justify-end">
        <button class="px-5 py-2.5 rounded-lg bg-gray-900 hover:bg-gray-800 text-white font-medium disabled:opacity-60"
                :disabled="menyimpan" x-text="menyimpan ? 'Menyimpan...' : 'Simpan pengaturan'">Simpan pengaturan</button>
    </div>
</form>
@endsection
