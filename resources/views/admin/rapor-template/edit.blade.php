@extends('layouts.app')

@section('header')
Template Rapor
@endsection

@section('content')

@php
    $input = 'w-full border border-gray-300 rounded-lg px-3 py-2 text-sm';
    $label = 'block text-sm font-medium text-gray-700 mb-1';
    $urlGambar = fn (?string $path) => $path ? asset('storage/' . $path) : null;
    // versi di URL supaya pratinjau dimuat ulang setiap kali template disimpan
    $urlPratinjau = route('rapor-template.pratinjau', $parameter + ['v' => optional($template->updated_at)->timestamp ?? 0]);
@endphp

@if(session('success'))
<div class="mb-4 p-3 rounded-xl bg-green-50 text-green-700 border border-green-200 text-sm">{{ session('success') }}</div>
@endif
@if($errors->any())
<div class="mb-4 p-3 rounded-xl bg-red-50 text-red-700 border border-red-200 text-sm">
    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
</div>
@endif

{{-- ================= PILIH TEMPLATE ================= --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-4">
    <form method="GET" class="lg:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm p-4">
        <p class="text-sm font-semibold text-gray-800 mb-3">Template untuk</p>
        <div class="flex flex-wrap items-end gap-3">
            @if($cabangs->isNotEmpty())
            <div>
                <label class="{{ $label }}">Cabang</label>
                <select name="cabang_id" onchange="this.form.submit()" class="{{ $input }} sm:min-w-[14rem]">
                    <option value="">Semua cabang</option>
                    @foreach($cabangs as $c)
                    <option value="{{ $c->id }}" @selected($cabangId === $c->id)>{{ $c->nama_cabang }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div>
                <label class="{{ $label }}">Materi</label>
                <select name="materi_id" onchange="this.form.submit()" class="{{ $input }} sm:min-w-[14rem]">
                    <option value="">Semua materi</option>
                    @foreach($materis as $m)
                    <option value="{{ $m->id }}" @selected($materiId === $m->id)>{{ $m->nama_materi }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <p class="text-xs text-gray-500 mt-3">
            Template dipilih otomatis dari materi pada penugasan rapor. Urutan pakai:
            cabang + materi → cabang → materi (semua cabang) → semua cabang &amp; materi.
        </p>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
        <p class="text-sm font-semibold text-gray-800 mb-2">Template yang sudah diatur</p>
        @forelse($daftar as $d)
            <a href="{{ route('rapor-template.edit', array_filter(['cabang_id' => $cabangs->isNotEmpty() ? $d->cabang_id : null, 'materi_id' => $d->materi_id])) }}"
               class="flex items-center justify-between gap-2 px-2 py-1.5 -mx-2 rounded-lg text-sm hover:bg-gray-50
                      {{ $d->cabang_id === $cabangId && $d->materi_id === $materiId ? 'bg-gray-100 font-medium' : '' }}">
                <span class="text-gray-800 truncate">{{ $d->cabang?->nama_cabang ?? 'Semua cabang' }} · {{ $d->materi?->nama_materi ?? 'semua materi' }}</span>
                <span class="w-3 h-3 rounded-full shrink-0 border border-black/10" style="background: {{ $d->warna }}"></span>
            </a>
        @empty
            <p class="text-sm text-gray-500">Belum ada. Semua rapor memakai tampilan rapor semula.</p>
        @endforelse
    </div>
</div>

@unless($milikSendiri)
<div class="mb-4 p-3 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 text-sm">
    <strong>{{ $namaTujuan }}</strong> belum punya template sendiri.
    Saat ini memakai {{ $sumber ? 'template ' . $sumber : 'tampilan rapor semula' }} (isian di bawah).
    Klik <strong>Simpan</strong> untuk membuat template khusus.
</div>
@endunless

{{-- ================= FORM ================= --}}
<form method="POST" action="{{ route('rapor-template.update') }}" enctype="multipart/form-data"
      class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    @csrf @method('PUT')
    @if($cabangs->isNotEmpty())<input type="hidden" name="cabang_id" value="{{ $cabangId }}">@endif
    <input type="hidden" name="materi_id" value="{{ $materiId }}">

    {{-- KOP --}}
    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
        <h3 class="text-sm font-semibold text-gray-800">Kop rapor</h3>
        <div>
            <label class="{{ $label }}">Judul <span class="text-red-500">*</span></label>
            <input name="judul" value="{{ old('judul', $template->judul) }}" required maxlength="150" class="{{ $input }}">
        </div>
        <div>
            <label class="{{ $label }}">Subjudul</label>
            <input name="subjudul" value="{{ old('subjudul', $template->subjudul) }}" maxlength="150" class="{{ $input }}"
                   placeholder="mis. MyRobo Cabang Cianjur">
            <p class="text-xs text-gray-500 mt-1">Semester dan tahun ajaran selalu tampil otomatis di bawahnya.</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="{{ $label }}">Warna header tabel</label>
                <div class="flex items-center gap-2">
                    <input type="color" name="warna" value="{{ old('warna', $template->warna) }}" class="h-10 w-14 rounded border border-gray-300">
                    <span class="text-xs text-gray-500">teks otomatis hitam/putih</span>
                </div>
            </div>
            <div>
                <label class="{{ $label }}">Ukuran kertas</label>
                <select name="ukuran_kertas" class="{{ $input }}">
                    <option value="F4" @selected(old('ukuran_kertas', $template->ukuran_kertas) === 'F4')>F4 (210 × 330 mm)</option>
                    <option value="A4" @selected(old('ukuran_kertas', $template->ukuran_kertas) === 'A4')>A4 (210 × 297 mm)</option>
                </select>
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="hidden" name="tampilkan_logo_sekolah" value="0">
            <input type="checkbox" name="tampilkan_logo_sekolah" value="1" class="rounded border-gray-300"
                   @checked(old('tampilkan_logo_sekolah', $template->tampilkan_logo_sekolah))>
            Tampilkan logo sekolah di kiri atas
        </label>
        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="hidden" name="tampilkan_watermark" value="0">
            <input type="checkbox" name="tampilkan_watermark" value="1" class="rounded border-gray-300"
                   @checked(old('tampilkan_watermark', $template->tampilkan_watermark))>
            Watermark robot MyRobo di latar halaman
        </label>
        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="hidden" name="tampilkan_predikat" value="0">
            <input type="checkbox" name="tampilkan_predikat" value="1" class="rounded border-gray-300"
                   @checked(old('tampilkan_predikat', $template->tampilkan_predikat))>
            Tampilkan keterangan kategori predikat (A/B/C)
        </label>
        <div>
            <label class="{{ $label }}">Logo kanan atas</label>
            <div class="flex items-center gap-4">
                <img src="{{ $urlGambar($template->logo_kanan) ?? asset(\App\Models\RaporTemplate::LOGO_BAWAAN) }}"
                     alt="Logo kanan" class="h-14 w-14 object-contain border border-gray-200 rounded bg-white">
                <div class="space-y-1 min-w-0">
                    <input type="file" name="logo_kanan_file" accept="image/png,image/jpeg" class="text-sm w-full">
                    @if($template->logo_kanan)
                    <label class="flex items-center gap-2 text-xs text-gray-600">
                        <input type="checkbox" name="hapus_logo_kanan" value="1" class="rounded border-gray-300"> Kembali ke logo aplikasi
                    </label>
                    @endif
                    <p class="text-xs text-gray-500">PNG/JPG, maks 1 MB.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ISI & PENANDATANGAN --}}
    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
        <h3 class="text-sm font-semibold text-gray-800">Judul bagian</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="{{ $label }}">Bagian I</label>
                <input name="label_aspek_teknis" value="{{ old('label_aspek_teknis', $template->label_aspek_teknis) }}" required maxlength="100" class="{{ $input }}">
            </div>
            <div>
                <label class="{{ $label }}">Bagian II</label>
                <input name="label_aspek_karakter" value="{{ old('label_aspek_karakter', $template->label_aspek_karakter) }}" required maxlength="100" class="{{ $input }}">
            </div>
            <div>
                <label class="{{ $label }}">Bagian III</label>
                <input name="label_hasil" value="{{ old('label_hasil', $template->label_hasil) }}" required maxlength="100" class="{{ $input }}">
            </div>
            <div>
                <label class="{{ $label }}">Catatan</label>
                <input name="label_kesimpulan" value="{{ old('label_kesimpulan', $template->label_kesimpulan) }}" required maxlength="100" class="{{ $input }}">
            </div>
            <div>
                <label class="{{ $label }}">Baris materi</label>
                <input name="label_level" value="{{ old('label_level', $template->label_level) }}" required maxlength="50" class="{{ $input }}">
                <p class="text-xs text-gray-500 mt-1">mis. "Level: Maze Solving"</p>
            </div>
        </div>

        <h3 class="text-sm font-semibold text-gray-800 pt-2">Penandatangan <span class="font-normal text-gray-500">(opsional: kosongkan nama untuk tanpa tanda tangan)</span></h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="{{ $label }}">Kota</label>
                <input name="kota" value="{{ old('kota', $template->kota) }}" maxlength="100" class="{{ $input }}" placeholder="Cianjur">
            </div>
            <div>
                <label class="{{ $label }}">Jabatan</label>
                <input name="jabatan_penandatangan" value="{{ old('jabatan_penandatangan', $template->jabatan_penandatangan) }}" maxlength="100"
                       class="{{ $input }}" placeholder="mis. Koordinator Instruktur">
            </div>
            <div class="sm:col-span-2">
                <label class="{{ $label }}">Nama</label>
                <input name="nama_penandatangan" value="{{ old('nama_penandatangan', $template->nama_penandatangan) }}" maxlength="100" class="{{ $input }}">
            </div>
        </div>
        <div>
            <label class="{{ $label }}">Gambar tanda tangan</label>
            <div class="flex items-center gap-4">
                @php $ttdSekarang = $urlGambar($template->ttd); @endphp
                @if($ttdSekarang)
                <img src="{{ $ttdSekarang }}" alt="Tanda tangan" class="h-14 w-24 object-contain border border-gray-200 rounded bg-white">
                @else
                <div class="h-14 w-24 flex items-center justify-center border border-dashed border-gray-300 rounded text-xs text-gray-400">kosong</div>
                @endif
                <div class="space-y-1 min-w-0">
                    <input type="file" name="ttd_file" accept="image/png,image/jpeg" class="text-sm w-full">
                    @if($template->ttd)
                    <label class="flex items-center gap-2 text-xs text-gray-600">
                        <input type="checkbox" name="hapus_ttd" value="1" class="rounded border-gray-300"> Hapus tanda tangan
                    </label>
                    @endif
                    <p class="text-xs text-gray-500">PNG latar transparan paling rapi. Maks 1 MB.</p>
                </div>
            </div>
        </div>
        <div>
            <label class="{{ $label }}">Catatan kaki</label>
            <input name="catatan_kaki" value="{{ old('catatan_kaki', $template->catatan_kaki) }}" maxlength="500" class="{{ $input }}"
                   placeholder="mis. alamat & kontak cabang">
        </div>
    </section>

    <div class="lg:col-span-2 flex flex-wrap justify-end gap-2">
        <button class="px-5 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-sm font-medium">Simpan &amp; perbarui pratinjau</button>
    </div>
</form>

@if($milikSendiri)
<form method="POST" action="{{ route('rapor-template.destroy') }}" class="flex justify-end mt-2"
      data-konfirmasi-judul="Hapus template ini?" data-konfirmasi="Template {{ $namaTujuan }} dihapus; rapor kembali memakai template yang lebih umum.">
    @csrf @method('DELETE')
    @if($cabangs->isNotEmpty())<input type="hidden" name="cabang_id" value="{{ $cabangId }}">@endif
    <input type="hidden" name="materi_id" value="{{ $materiId }}">
    <button class="text-sm text-gray-500 hover:text-red-600 underline decoration-dotted">Hapus template ini</button>
</form>
@endif

{{-- ================= KOMPONEN PENILAIAN ================= --}}
<section id="komponen" class="mt-6 bg-white rounded-xl border border-gray-200 shadow-sm">
    <div class="px-5 py-3 border-b">
        <h3 class="text-sm font-semibold text-gray-800">Komponen penilaian</h3>
        <p class="text-xs text-gray-500">
            Berlaku untuk semua cabang &amp; materi. Instruktur memberi skor 0–100 tiap komponen aktif; rata-rata, nilai akhir, dan predikat dihitung otomatis.
            Rapor yang sudah dinilai tidak ikut berubah.
        </p>
    </div>

    <div class="divide-y divide-gray-100">
        @foreach(\App\Models\KomponenPenilaian::ASPEK as $kodeAspek => $namaAspek)
        <div class="px-5 py-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">{{ $namaAspek }}</p>
            @forelse($komponens->where('aspek', $kodeAspek) as $k)
                @if($bolehKelolaKomponen)
                <form method="POST" action="{{ route('komponen-penilaian.update', $k) }}"
                      class="grid grid-cols-12 gap-2 items-center py-1.5 {{ $k->aktif ? '' : 'opacity-60' }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="aspek" value="{{ $k->aspek }}">
                    <input type="number" name="urutan" value="{{ $k->urutan }}" min="0" max="999" title="Urutan"
                           class="col-span-3 md:col-span-1 border border-gray-300 rounded-lg px-2 py-1.5 text-sm">
                    <input name="nama" value="{{ $k->nama }}" required maxlength="100"
                           class="col-span-9 md:col-span-3 border border-gray-300 rounded-lg px-2 py-1.5 text-sm font-medium">
                    <input name="keterangan" value="{{ $k->keterangan }}" maxlength="255"
                           class="col-span-12 md:col-span-5 border border-gray-300 rounded-lg px-2 py-1.5 text-sm">
                    <label class="col-span-4 md:col-span-1 flex items-center gap-1 text-xs text-gray-600">
                        <input type="checkbox" name="aktif" value="1" class="rounded border-gray-300" @checked($k->aktif)> aktif
                    </label>
                    <div class="col-span-8 md:col-span-2 flex justify-end gap-2">
                        <button class="text-xs px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-50">Simpan</button>
                        <button form="hapus-komponen-{{ $k->id }}" class="text-xs px-2 py-1.5 text-gray-500 hover:text-red-600">Hapus</button>
                    </div>
                </form>
                <form id="hapus-komponen-{{ $k->id }}" method="POST" action="{{ route('komponen-penilaian.destroy', $k) }}"
                      data-konfirmasi-judul="Hapus komponen {{ $k->nama }}?" data-konfirmasi="Bila sudah dipakai di rapor, komponen hanya dinonaktifkan supaya riwayat tetap utuh." class="hidden">
                    @csrf @method('DELETE')
                </form>
                @else
                <div class="py-1 text-sm {{ $k->aktif ? '' : 'text-gray-400 line-through' }}">
                    <span class="font-medium text-gray-800">{{ $k->nama }}</span>
                    <span class="text-gray-500">— {{ $k->keterangan }}</span>
                </div>
                @endif
            @empty
                <p class="text-sm text-gray-500 py-1">Belum ada komponen.</p>
            @endforelse

            @if($bolehKelolaKomponen)
            <form method="POST" action="{{ route('komponen-penilaian.store') }}" class="grid grid-cols-12 gap-2 items-center pt-2">
                @csrf
                <input type="hidden" name="aspek" value="{{ $kodeAspek }}">
                <input type="number" name="urutan" value="{{ ($komponens->where('aspek', $kodeAspek)->max('urutan') ?? 0) + 1 }}" min="0" max="999"
                       class="col-span-3 md:col-span-1 border border-dashed border-gray-300 rounded-lg px-2 py-1.5 text-sm">
                <input name="nama" required maxlength="100" placeholder="Komponen baru"
                       class="col-span-9 md:col-span-3 border border-dashed border-gray-300 rounded-lg px-2 py-1.5 text-sm">
                <input name="keterangan" maxlength="255" placeholder="Keterangan"
                       class="col-span-12 md:col-span-6 border border-dashed border-gray-300 rounded-lg px-2 py-1.5 text-sm">
                <div class="col-span-12 md:col-span-2 flex justify-end">
                    <button class="text-xs px-3 py-1.5 rounded-lg bg-gray-900 text-white hover:bg-gray-800">Tambah</button>
                </div>
            </form>
            @endif
        </div>
        @endforeach
    </div>
    @unless($bolehKelolaKomponen)
    <p class="px-5 py-3 text-xs text-gray-500 border-t">Daftar komponen diatur oleh superadmin karena berlaku untuk semua cabang.</p>
    @endunless
</section>

{{-- ================= PRATINJAU ================= --}}
<section class="mt-6 bg-white rounded-xl border border-gray-200 shadow-sm">
    <div class="px-5 py-3 border-b flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="text-sm font-semibold text-gray-800">Pratinjau PDF</h3>
            <p class="text-xs text-gray-500">Data contoh, memakai template yang tersimpan untuk {{ $namaTujuan }}. Perubahan di form tampil setelah disimpan.</p>
        </div>
        <a href="{{ $urlPratinjau }}" target="_blank" rel="noopener"
           class="inline-flex items-center gap-1.5 text-sm text-gray-600 hover:text-gray-900">
            <i data-feather="external-link" class="w-4 h-4"></i> Buka di tab baru
        </a>
    </div>
    <iframe src="{{ $urlPratinjau }}" title="Pratinjau rapor PDF" loading="lazy"
            class="w-full h-[80vh] min-h-[600px] rounded-b-xl bg-gray-100"></iframe>
</section>

@endsection
