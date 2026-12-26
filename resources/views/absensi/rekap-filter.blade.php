@extends('layouts.app')

@section('header')
Rekap Absensi
@endsection

@section('content')

{{-- ================= FILTER ================= --}}
<form method="GET"
      action="{{ route('absensi.rekap.filter') }}"
      class="bg-[#F6FAFB] border border-[#E3EEF0]
             rounded-2xl shadow-sm mb-6 p-5">

    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4 items-end">

        {{-- JENIS PESERTA --}}
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Jenis Peserta
            </label>
            <select name="jenis_peserta"
                    id="jenis_peserta"
                    class="w-full bg-white border border-[#E3EEF0]
                           rounded-lg px-3 py-2 text-sm">
                <option value="">Semua</option>
                <option value="sekolah"
                    {{ request('jenis_peserta') === 'sekolah' ? 'selected' : '' }}>
                    Sekolah
                </option>
                <option value="home_private"
                    {{ request('jenis_peserta') === 'home_private' ? 'selected' : '' }}>
                    Home Private
                </option>
            </select>
        </div>

        {{-- CABANG (SUPERADMIN) --}}
        @if(auth()->user()->role === 'superadmin' && isset($cabangs))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Cabang</label>
                        <select name="cabang_id" class="w-full bg-white border border-[#E3EEF0] rounded-lg px-3 py-2 text-sm">
                            <option value="">-- Semua Cabang --</option>
                            @foreach($cabangs as $cb)
                                <option value="{{ $cb->id }}" {{ (string)request('cabang_id') === (string)$cb->id ? 'selected' : '' }}>
                                    {{ $cb->nama_cabang }} ({{ $cb->kode_cabang }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

        {{-- SEKOLAH --}}
        <div id="sekolah-wrapper">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Sekolah
            </label>

            @if(in_array(auth()->user()->role, ['superadmin', 'admin', 'admin_cabang', 'bendahara', 'sekretaris']))
                <select name="sekolah_id"
                        id="sekolah_id"
                        class="w-full bg-white border border-[#E3EEF0]
                               rounded-lg px-3 py-2 text-sm">
                    <option value="">-- Semua Sekolah --</option>
                    @foreach($sekolahs as $s)
                        <option value="{{ $s->id }}"
                            {{ (string)request('sekolah_id') === (string)$s->id ? 'selected' : '' }}>
                            {{ $s->nama_sekolah }}
                        </option>
                    @endforeach
                </select>
            @else
                <input type="hidden"
                       id="sekolah_id"
                       name="sekolah_id"
                       value="{{ auth()->user()->sekolah_id }}">
                <div class="px-3 py-2 bg-white border border-[#E3EEF0]
                            rounded-lg text-sm text-gray-700">
                    {{ auth()->user()->sekolah?->nama_sekolah ?? '-' }}
                </div>
            @endif
        </div>

        {{-- TANGGAL MULAI --}}
        <div>
            <label class="block text-sm font-medium mb-1">Tanggal Mulai</label>
            <input type="date"
                   name="tanggal_mulai"
                   value="{{ request('tanggal_mulai') }}"
                   class="w-full bg-white border border-[#E3EEF0]
                          rounded-lg px-3 py-2 text-sm">
        </div>

        {{-- TANGGAL SELESAI --}}
        <div>
            <label class="block text-sm font-medium mb-1">Tanggal Selesai</label>
            <input type="date"
                   name="tanggal_selesai"
                   value="{{ request('tanggal_selesai') }}"
                   class="w-full bg-white border border-[#E3EEF0]
                          rounded-lg px-3 py-2 text-sm">
        </div>

        {{-- ACTION --}}
        <div class="flex gap-2">
            <button
                class="flex-1 bg-[#8FBFC2] hover:bg-[#6FA9AD]
                       px-4 py-2 rounded-lg font-semibold">
                Tampilkan
            </button>

            <a href="{{ route('absensi.rekap.filter') }}"
               class="flex-1 border border-[#E3EEF0]
                      px-4 py-2 rounded-lg text-center text-sm">
                Reset
            </a>
        </div>

    </div>
</form>



{{-- ================= EXPORT ================= --}}
@if(request()->filled('tanggal_mulai') && request()->filled('tanggal_selesai'))
<form method="GET"
      action="{{ route('absensi.rekap.export-pdf') }}"
      target="_blank"
      class="mb-4 inline-block">

    <input type="hidden" name="sekolah_id" value="{{ request('sekolah_id') }}">
    <input type="hidden" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}">
    <input type="hidden" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}">

    <button
        class="inline-flex items-center gap-2
               border border-[#E3EEF0]
               px-4 py-2 rounded-lg text-sm
               hover:bg-[#F6FAFB]">
        Export PDF
    </button>
</form>

<a href="{{ route('absensi.rekap.export-excel') }}?sekolah_id={{ request('sekolah_id') }}&tanggal_mulai={{ request('tanggal_mulai') }}&tanggal_selesai={{ request('tanggal_selesai') }}&jenis_peserta={{ request('jenis_peserta') }}"
   class="inline-flex items-center gap-2 bg-green-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-green-700 mb-4 ml-2">
    Export Excel
</a>
@endif

@php $canEditAbsensi = in_array(auth()->user()->role, ['superadmin', 'admin', 'admin_cabang', 'sekretaris']); @endphp


{{-- ================= GRID LAYOUT ================= --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    {{-- ================= LEFT: INSTRUKTUR ================= --}}
    <div>
        <h3 class="font-bold text-lg text-gray-800 mb-3 flex items-center gap-2">
            <span class="bg-[#8FBFC2] text-white p-1 rounded">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z" />
                </svg>
            </span>
            Absensi Instruktur
        </h3>

        {{-- MOBILE VIEW INSTRUKTUR --}}
        <div class="space-y-4 md:hidden mb-6">
            @forelse($absensiInstrukturs as $ai)
            <div class="bg-white border border-[#E3EEF0] rounded-xl p-4 shadow-sm text-sm">
                <div class="font-semibold text-gray-800">
                    {{ $ai->instruktur->name }}
                </div>
                <div class="text-xs text-gray-600">
                    {{ $ai->jadwal->sekolah->nama_sekolah ?? 'Home Private' }}
                </div>
                <div class="mt-2 text-xs">
                    <strong>Kegiatan:</strong> {{ $ai->jadwal->nama_kegiatan ?? '-' }}
                </div>
                <div class="text-xs mt-1">
                    {{ $ai->tanggal->format('d/m/Y') }}
                </div>
                <div class="mt-3">
                    <span class="px-2 py-1 rounded-full text-xs font-semibold
                        @if($ai->status === 'hadir') bg-green-100 text-green-700
                        @elseif($ai->status === 'sakit') bg-yellow-100 text-yellow-700
                        @elseif($ai->status === 'izin') bg-blue-100 text-blue-700
                        @else bg-red-100 text-red-700 @endif">
                        {{ ucfirst($ai->status) }}
                    </span>
                </div>
            </div>
            @empty
            <div class="text-center text-gray-500 py-4 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                Tidak ada data instruktur
            </div>
            @endforelse
        </div>

        {{-- DESKTOP VIEW INSTRUKTUR --}}
        <div class="hidden md:block bg-white border border-[#E3EEF0] rounded-2xl shadow-sm overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-[#F6FAFB] border-b border-[#E3EEF0]">
                    <tr>
                        <th class="px-4 py-2 text-left">No</th>
                        <th class="px-4 py-2 text-left">Instruktur</th>
                        <th class="px-4 py-2 text-left">Lokasi</th>
                        <th class="px-4 py-2 text-center">Tgl & Status</th>
                        @if($canEditAbsensi)<th class="px-4 py-2 text-center">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E3EEF0]">
                    @forelse($absensiInstrukturs as $i => $ai)
                    <tr>
                        <td class="px-4 py-2 text-gray-500">{{ $i + 1 }}</td>
                        <td class="px-4 py-2 font-medium text-gray-900">
                            {{ $ai->instruktur->name }}
                            <div class="text-xs text-gray-500 font-normal">
                                {{ $ai->jadwal->nama_kegiatan ?? '-' }}
                            </div>
                        </td>
                        <td class="px-4 py-2">
                            {{ $ai->jadwal->sekolah->nama_sekolah ?? 'Home Private' }}
                        </td>
                        <td class="px-4 py-2 text-center">
                            <div class="text-xs mb-1">{{ $ai->tanggal->format('d/m/y') }}</div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wide
                                @if($ai->status === 'hadir') bg-green-100 text-green-700
                                @elseif($ai->status === 'sakit') bg-yellow-100 text-yellow-700
                                @elseif($ai->status === 'izin') bg-blue-100 text-blue-700
                                @else bg-red-100 text-red-700 @endif">
                                {{ $ai->status }}
                            </span>
                        </td>
                        @if($canEditAbsensi)
                        <td class="px-4 py-2 text-center whitespace-nowrap">
                            <button onclick="editAbsensiInstruktur({{ $ai->id }}, '{{ $ai->status }}', {{ json_encode($ai->keterangan) }}, '{{ $ai->tanggal->format('Y-m-d') }}')"
                                class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded text-xs">Edit</button>
                            <form method="POST" action="{{ route('absensi-instruktur.destroy', $ai->id) }}" class="inline" data-konfirmasi-judul="Hapus absensi instruktur ini?" data-konfirmasi="Absensi instruktur dipakai untuk menghitung gaji; menghapusnya mengurangi gaji periode itu.">
                                @csrf @method('DELETE')
                                <button class="bg-red-100 text-red-700 px-2 py-1 rounded text-xs">Hapus</button>
                            </form>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $canEditAbsensi ? 5 : 4 }}" class="px-4 py-8 text-center text-gray-500 italic">
                            Tidak ada data absensi instruktur
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{$absensiInstrukturs->links()}}</div>
    </div>

    {{-- ================= RIGHT: PESERTA ================= --}}
    <div>
        <h3 class="font-bold text-lg text-gray-800 mb-3 flex items-center gap-2">
            <span class="bg-[#8FBFC2] text-white p-1 rounded">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z" />
                </svg>
            </span>
            Absensi Peserta
        </h3>

        {{-- MOBILE VIEW PESERTA --}}
        <div class="space-y-4 md:hidden">
            @forelse($absensis as $a)
            @php
                $namaPeserta = $a->isSekolah() ? $a->peserta?->nama : $a->homePrivate?->nama_peserta;
                $namaSekolah = $a->jadwal?->sekolah?->nama_sekolah ?? 'Home Private';
            @endphp
            <div class="bg-white border border-[#E3EEF0] rounded-xl p-4 shadow-sm text-sm">
                <div class="font-semibold text-gray-800">
                    {{ $namaPeserta ?? '-' }}
                </div>
                <div class="text-xs text-gray-600">
                    {{ $namaSekolah }}
                </div>
                <div class="mt-2 text-xs">
                    <strong>Kegiatan:</strong> {{ $a->jadwal?->nama_kegiatan ?? '-' }}
                </div>
                <div class="text-xs mt-1">
                    {{ optional($a->tanggal)->format('d/m/Y') }}
                </div>
                <div class="mt-3">
                    <span class="px-2 py-1 rounded-full text-xs font-semibold
                        @if($a->status === 'hadir') bg-green-100 text-green-700
                        @elseif($a->status === 'sakit') bg-yellow-100 text-yellow-700
                        @elseif($a->status === 'izin') bg-blue-100 text-blue-700
                        @else bg-red-100 text-red-700 @endif">
                        {{ ucfirst($a->status) }}
                    </span>
                </div>
            </div>
            @empty
            <div class="text-center text-gray-500 py-6 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                Tidak ada data absensi peserta
            </div>
            @endforelse
        </div>

        {{-- DESKTOP VIEW PESERTA --}}
        <div class="hidden md:block bg-white border border-[#E3EEF0] rounded-2xl shadow-sm overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-[#F6FAFB] border-b border-[#E3EEF0]">
                    <tr>
                        <th class="px-4 py-2 text-left">No</th>
                        <th class="px-4 py-2 text-left">Peserta</th>
                        <th class="px-4 py-2 text-left">Lokasi</th>
                        <th class="px-4 py-2 text-center">Tgl & Status</th>
                        @if($canEditAbsensi)<th class="px-4 py-2 text-center">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E3EEF0]">
                    @forelse($absensis as $i => $a)
                    @php
                        $namaPeserta = $a->isSekolah() ? $a->peserta?->nama : $a->homePrivate?->nama_peserta;
                    @endphp
                    <tr>
                        <td class="px-4 py-2 text-gray-500">{{ $i + 1 }}</td>
                        <td class="px-4 py-2 font-medium text-gray-900">
                            {{ $namaPeserta ?? '-' }}
                            <div class="text-xs text-gray-500 font-normal">
                                {{ $a->jadwal?->nama_kegiatan ?? '-' }}
                            </div>
                        </td>
                        <td class="px-4 py-2">
                            {{ $a->jadwal?->sekolah?->nama_sekolah ?? 'Home Private' }}
                        </td>
                        <td class="px-4 py-2 text-center">
                            <div class="text-xs mb-1">{{ optional($a->tanggal)->format('d/m/y') }}</div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wide
                                @if($a->status === 'hadir') bg-green-100 text-green-700
                                @elseif($a->status === 'sakit') bg-yellow-100 text-yellow-700
                                @elseif($a->status === 'izin') bg-blue-100 text-blue-700
                                @else bg-red-100 text-red-700 @endif">
                                {{ $a->status }}
                            </span>
                        </td>
                        @if($canEditAbsensi)
                        <td class="px-4 py-2 text-center whitespace-nowrap">
                            <button onclick="editAbsensi({{ $a->id }}, '{{ $a->status }}', {{ json_encode($a->keterangan) }}, '{{ optional($a->tanggal)->format('Y-m-d') }}')"
                                class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded text-xs">Edit</button>
                            <form method="POST" action="{{ route('absensi.destroy', $a->id) }}" class="inline" data-konfirmasi-judul="Hapus absensi peserta ini?" data-konfirmasi="Catatan kehadiran ini dihapus permanen.">
                                @csrf @method('DELETE')
                                <button class="bg-red-100 text-red-700 px-2 py-1 rounded text-xs">Hapus</button>
                            </form>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $canEditAbsensi ? 5 : 4 }}" class="px-4 py-8 text-center text-gray-500 italic">
                            Tidak ada data absensi peserta
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{$absensis->links()}}</div>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const jenisSelect   = document.getElementById('jenis_peserta');
    const sekolahWrap   = document.getElementById('sekolah-wrapper');
    const sekolahSelect = document.getElementById('sekolah_id');

    function toggleSekolah() {
        if (jenisSelect.value === 'home_private') {
            sekolahWrap.classList.add('hidden');
            if (sekolahSelect) {
                sekolahSelect.value = '';
            }
        } else {
            sekolahWrap.classList.remove('hidden');
        }
    }

    jenisSelect.addEventListener('change', toggleSekolah);
    toggleSekolah();
});
</script>

@if($canEditAbsensi)
<script>
    // ================= EDIT ABSENSI MODAL =================
    window.editAbsensi = function(id, status, keterangan, tanggal) {
        Swal.fire({
            title: 'Edit Absensi Peserta',
            html: absensiForm(status, keterangan, tanggal),
            showConfirmButton: false,
            width: 500,
            footer: `<div class="flex gap-2">
                <button onclick="submitAbsensi(${id})" class="bg-[#8FBFC2] text-white px-4 py-2 rounded-lg text-sm">Simpan</button>
                <button onclick="Swal.close()" class="border px-4 py-2 rounded-lg text-sm">Batal</button>
            </div>`
        });
    };

    window.editAbsensiInstruktur = function(id, status, keterangan, tanggal) {
        Swal.fire({
            title: 'Edit Absensi Instruktur',
            html: absensiForm(status, keterangan, tanggal),
            showConfirmButton: false,
            width: 500,
            footer: `<div class="flex gap-2">
                <button onclick="submitAbsensiInstruktur(${id})" class="bg-[#8FBFC2] text-white px-4 py-2 rounded-lg text-sm">Simpan</button>
                <button onclick="Swal.close()" class="border px-4 py-2 rounded-lg text-sm">Batal</button>
            </div>`
        });
    };

    function absensiForm(status, keterangan, tanggal) {
        const opts = ['hadir','sakit','izin','alfa'].map(s =>
            `<label class="flex items-center gap-2">
                <input type="radio" name="sw_status" value="${s}" ${s===status?'checked':''}>
                <span class="capitalize">${s}</span>
            </label>`
        ).join('');
        return `<div class="text-left text-sm space-y-3">
            <div class="flex gap-4">${opts}</div>
            <input id="sw_ket" class="w-full border rounded px-3 py-2" placeholder="Keterangan" value="${keterangan ?? ''}">
            <input id="sw_tgl" type="date" class="w-full border rounded px-3 py-2" value="${tanggal ?? ''}">
        </div>`;
    }

    function submitAbsensi(id) {
        const f = document.createElement('form');
        f.method = 'POST';
        f.action = `${window.INTERNAL_BASE}/absensi/${id}`;
        f.innerHTML = `<input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="hidden" name="_method" value="PUT">
            <input type="hidden" name="status" value="${document.querySelector('input[name=sw_status]:checked')?.value || 'alfa'}">
            <input type="hidden" name="keterangan" value="${document.getElementById('sw_ket')?.value || ''}">
            <input type="hidden" name="tanggal" value="${document.getElementById('sw_tgl')?.value || ''}">`;
        document.body.appendChild(f);
        f.submit();
    }

    function submitAbsensiInstruktur(id) {
        const f = document.createElement('form');
        f.method = 'POST';
        f.action = `${window.INTERNAL_BASE}/absensi-instruktur/${id}`;
        f.innerHTML = `<input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="hidden" name="_method" value="PUT">
            <input type="hidden" name="status" value="${document.querySelector('input[name=sw_status]:checked')?.value || 'alfa'}">
            <input type="hidden" name="keterangan" value="${document.getElementById('sw_ket')?.value || ''}">
            <input type="hidden" name="tanggal" value="${document.getElementById('sw_tgl')?.value || ''}">`;
        document.body.appendChild(f);
        f.submit();
    }
    @endif
</script>
@endpush