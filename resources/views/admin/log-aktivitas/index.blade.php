@extends('layouts.app')

@section('header')
Log Aktivitas
@endsection

@section('content')

@php
    $warnaAksi = [
        'login'          => 'bg-gray-100 text-gray-700',
        'logout'         => 'bg-gray-100 text-gray-500',
        'login_gagal'    => 'bg-red-50 text-red-700',
        'dikunci'        => 'bg-red-100 text-red-800',
        'reset_password' => 'bg-amber-50 text-amber-700',
        'dibuat'         => 'bg-green-50 text-green-700',
        'diubah'         => 'bg-amber-50 text-amber-700',
        'dihapus'        => 'bg-red-50 text-red-700',
        'mengunduh'      => 'bg-gray-100 text-gray-700',
        'import'         => 'bg-green-50 text-green-700',
    ];
    $labelAksi = [
        'login' => 'Login', 'logout' => 'Logout', 'login_gagal' => 'Login gagal', 'dikunci' => 'Dikunci',
        'reset_password' => 'Reset password', 'dibuat' => 'Tambah', 'diubah' => 'Ubah', 'dihapus' => 'Hapus',
        'mengunduh' => 'Unduh', 'import' => 'Import',
    ];
    $tampilNilai = function ($v) {
        if ($v === null || $v === '') return '—';
        if (is_bool($v)) return $v ? 'Ya' : 'Tidak';
        if (is_array($v)) return json_encode($v, JSON_UNESCAPED_UNICODE);
        return \Illuminate\Support\Str::limit((string) $v, 80);
    };
@endphp

{{-- RINGKASAN 7 HARI --}}
<p class="text-xs text-gray-500 uppercase tracking-wide mb-2">7 hari terakhir</p>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <x-stat-card label="Login berhasil" :value="$loginSukses" icon="log-in" />
    <x-stat-card label="Login gagal / dikunci" :value="$loginGagal" icon="alert-triangle"
        :value-class="$loginGagal > 0 ? 'text-red-600' : 'text-gray-900'" />
    <x-stat-card label="Perubahan data" :value="$perubahanData" icon="edit-3" />
    <x-stat-card label="Unduhan dokumen" :value="$unduhan" icon="download" />
</div>

{{-- FILTER --}}
<form method="GET" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 mb-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <div class="lg:col-span-2">
            <label class="block text-xs font-medium text-gray-600 mb-1">Cari</label>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Deskripsi, nama, atau IP"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">User</label>
            <select name="user_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">Semua user</option>
                @foreach($users as $u)
                <option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }} ({{ $u->role }})</option>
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
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Dari tanggal</label>
            <input type="date" name="dari" value="{{ request('dari') }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Sampai tanggal</label>
            <input type="date" name="sampai" value="{{ request('sampai') }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
    </div>
    <input type="hidden" name="kategori" value="{{ request('kategori') }}">
    <div class="flex gap-2 mt-3">
        <button class="bg-gray-900 hover:bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium">Terapkan</button>
        <a href="{{ route('log-aktivitas.index') }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg text-sm">Reset</a>
    </div>
</form>

{{-- TAB KATEGORI --}}
<div class="flex flex-wrap gap-1 mb-4 border-b border-gray-200">
    @foreach(['' => 'Semua'] + $kategoriList as $kode => $nama)
    <a href="{{ request()->fullUrlWithQuery(['kategori' => $kode ?: null, 'page' => null]) }}"
       class="px-3 py-2 text-sm -mb-px border-b-2 {{ (string) request('kategori') === (string) $kode ? 'border-gray-900 text-gray-900 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-800' }}">
        {{ $nama }}
    </a>
    @endforeach
</div>

{{-- TABEL --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
    <table class="tabel-hp w-full text-sm min-w-[760px]">
        <thead class="bg-gray-50 border-b text-xs uppercase tracking-wider text-gray-600">
            <tr>
                <th class="px-4 py-3 text-left w-36">Waktu</th>
                <th class="px-4 py-3 text-left w-44">User</th>
                <th class="px-4 py-3 text-left w-28">Aksi</th>
                <th class="px-4 py-3 text-left">Keterangan</th>
                <th class="px-4 py-3 text-left w-32">IP</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
        @forelse($logs as $log)
            <tr class="align-top hover:bg-gray-50">
                <td class="px-4 py-3 whitespace-nowrap text-gray-600 tabular-nums">
                    {{ $log->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i:s') }}
                </td>
                <td class="px-4 py-3">
                    <div class="font-medium text-gray-900">{{ $log->user_name ?? '—' }}</div>
                    <div class="text-xs text-gray-500">{{ $log->user_role }}</div>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-block px-2 py-0.5 rounded-full text-xs font-medium whitespace-nowrap {{ $warnaAksi[$log->aksi] ?? 'bg-gray-100 text-gray-700' }}">
                        {{ $labelAksi[$log->aksi] ?? $log->aksi }}
                    </span>
                    <div class="text-xs text-gray-400 mt-1">{{ $log->label_kategori }}</div>
                </td>
                <td class="px-4 py-3 text-gray-800">
                    {{ $log->deskripsi }}
                    @if($log->perubahan)
                    <details class="mt-1">
                        <summary class="text-xs text-gray-500 cursor-pointer hover:text-gray-800">Lihat rincian ({{ count($log->perubahan) }})</summary>
                        <table class="mt-2 text-xs w-full border border-gray-100 rounded">
                            <thead class="bg-gray-50 text-gray-500">
                                <tr><th class="px-2 py-1 text-left">Kolom</th><th class="px-2 py-1 text-left">Sebelum</th><th class="px-2 py-1 text-left">Sesudah</th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                            @foreach($log->perubahan as $kolom => $nilai)
                                <tr>
                                    <td class="px-2 py-1 font-mono text-gray-600">{{ $kolom }}</td>
                                    <td class="px-2 py-1 text-gray-500">{{ $tampilNilai($nilai['dari'] ?? null) }}</td>
                                    <td class="px-2 py-1 text-gray-900">{{ $tampilNilai($nilai['ke'] ?? null) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </details>
                    @endif
                </td>
                <td class="px-4 py-3 text-xs text-gray-500 font-mono" title="{{ $log->user_agent }}">{{ $log->ip_address ?? '—' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-4 py-12 text-center text-gray-500">Belum ada aktivitas yang cocok dengan filter ini.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $logs->links() }}</div>

@endsection
