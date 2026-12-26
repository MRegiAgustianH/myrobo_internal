@extends('layouts.app')

@section('header')
Konten Website · Kompetisi & Prestasi
@endsection

@section('content')
<nav class="text-sm text-gray-600 mb-3" aria-label="Breadcrumb">
    <a href="{{ route('konten.index') }}" class="hover:text-gray-900 hover:underline">Konten Website</a>
    <span aria-hidden="true">/</span> <span class="text-gray-900">Kompetisi & Prestasi</span>
</nav>

@include('konten._flash')

<div class="flex flex-wrap items-start justify-between gap-3 mb-4">
    <!-- <p class="text-sm text-gray-700 max-w-2xl">
        Setiap kompetisi punya halaman sendiri di website berisi galeri foto dan daftar juara.
        Centang "Tampil di beranda" untuk menampilkannya di bagian prestasi terbaru.
    </p> -->
    @if(user_can('konten-website', 'create'))
    <a href="{{ route('konten.kompetisi.create') }}"
       class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-sm font-medium">
        <i data-feather="plus" class="w-4 h-4"></i> Tambah kompetisi
    </a>
    @endif
</div>

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
    <table class="tabel-hp w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 text-left">
            <tr>
                <th class="px-4 py-3">Kompetisi</th>
                <th class="px-4 py-3 w-32">Tanggal</th>
                <th class="px-4 py-3 w-32">Isi</th>
                <th class="px-4 py-3 w-40">Status</th>
                <th class="px-4 py-3 w-28 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
        @forelse($items as $k)
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3">
                    <a href="{{ route('konten.kompetisi.edit', $k) }}" class="font-medium text-gray-900 hover:underline">{{ $k->nama_id }}</a>
                    @if($k->lokasi)<div class="text-xs text-gray-600">{{ $k->lokasi }}</div>@endif
                </td>
                <td class="px-4 py-3 text-gray-700 whitespace-nowrap">{{ $k->tanggal?->translatedFormat('d M Y') ?? 'Belum diisi' }}</td>
                <td class="px-4 py-3 text-gray-700 whitespace-nowrap">{{ $k->foto_count }} foto, {{ $k->juara_count }} juara</td>
                <td class="px-4 py-3">
                    <span class="inline-block px-2 py-0.5 rounded-full text-xs font-medium {{ $k->tampil ? 'bg-green-50 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                        {{ $k->tampil ? 'Tampil' : 'Disembunyikan' }}
                    </span>
                    @if($k->di_beranda)<span class="inline-block mt-1 px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-800">Di beranda</span>@endif
                </td>
                <td class="sel-aksi px-4 py-3 text-right whitespace-nowrap">
                    <a href="{{ route('konten.kompetisi.edit', $k) }}" class="inline-block p-1.5 rounded text-gray-600 hover:text-gray-900 hover:bg-gray-100" title="Ubah" aria-label="Ubah {{ $k->nama_id }}">
                        <i data-feather="edit-2" class="w-4 h-4"></i>
                    </a>
                    @if(user_can('konten-website', 'delete'))
                    <form method="POST" action="{{ route('konten.kompetisi.destroy', $k) }}" class="inline"
                          data-konfirmasi-judul="Hapus kompetisi ini?" data-konfirmasi="{{ $k->nama_id }} beserta semua foto dan daftar juaranya akan dihapus dari website.">
                        @csrf @method('DELETE')
                        <button class="p-1.5 rounded text-gray-500 hover:text-red-700 hover:bg-red-50" title="Hapus" aria-label="Hapus {{ $k->nama_id }}">
                            <i data-feather="trash-2" class="w-4 h-4"></i>
                        </button>
                    </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-12 text-center text-gray-600">
                Belum ada kompetisi. Bagian prestasi tidak tampil di website sampai ada isinya.
            </td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
