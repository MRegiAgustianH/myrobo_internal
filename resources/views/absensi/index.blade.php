@extends('layouts.app')

@php
    $user = auth()->user();

    // Absensi instruktur (diri sendiri): hanya saat jam pelajaran
    $bolehAbsenInstruktur = $user->isInstruktur() && $jadwal->isDalamJamAbsensi();

    // Absensi peserta: aturan yang sama dengan server (AbsensiLangsungController::bolehMengisi)
    $bolehAbsenPeserta = user_can('absensi', 'create') && (! $user->isInstruktur() || $jadwal->isDalamJamAbsensi());

    $daftarPeserta = $pesertas->map(fn ($p) => [
        'id'   => (int) $p->id,
        'nama' => $jadwal->jenis_jadwal === 'sekolah' ? $p->nama : $p->nama_peserta,
    ])->values();

    $barisAwal = $absensiMap->map(fn ($a) => [
        'id'         => (int) ($a->peserta_id ?? $a->home_private_id),
        'status'     => $a->status,
        'keterangan' => $a->keterangan,
        'oleh'       => $a->pengisi?->name,
        'jam'        => $a->updated_at?->timezone(config('app.timezone'))->format('H.i'),
    ])->values();

    $statusList = [
        'hadir' => ['H', 'Hadir', 'bg-green-600 text-white border-green-600'],
        'sakit' => ['S', 'Sakit', 'bg-amber-500 text-white border-amber-500'],
        'izin'  => ['I', 'Izin',  'bg-sky-600 text-white border-sky-600'],
        'alfa'  => ['A', 'Alfa',  'bg-red-600 text-white border-red-600'],
    ];
@endphp

@section('header')
Absensi –
{{-- data lama bisa punya jadwal tanpa sekolah / home private: jangan sampai halaman crash --}}
{{ $jadwal->jenis_jadwal === 'sekolah'
    ? ($jadwal->sekolah?->nama_sekolah ?? $jadwal->nama_kegiatan . ' (sekolah belum diatur)')
    : ($jadwal->homePrivate?->nama_kegiatan ?? $jadwal->nama_kegiatan)
}}
/ {{ \Carbon\Carbon::parse($jadwal->tanggal_mulai)->translatedFormat('d F Y') }}
@endsection

@section('content')

@if(session('success'))
<div class="mb-4 p-3 rounded-xl bg-green-50 text-green-700 border border-green-200 text-sm">{{ session('success') }}</div>
@endif
@if(session('error'))
<div class="mb-4 p-3 rounded-xl bg-red-50 text-red-700 border border-red-200 text-sm">{{ session('error') }}</div>
@endif

<div x-data="absensiLangsung({
        peserta: @js($daftarPeserta),
        baris: @js($barisAwal),
        boleh: @js($bolehAbsenPeserta),
        alasan: @js($bolehAbsenPeserta ? null : \App\Http\Controllers\AbsensiLangsungController::alasanTerkunci($jadwal)),
        urlData: @js(route('absensi.langsung.data', $jadwal)),
        urlSimpan: @js(route('absensi.langsung.simpan', $jadwal)),
        urlSisaAlfa: @js(route('absensi.langsung.sisa-alfa', $jadwal)),
    })" x-init="mulai()">

{{-- ================= INSTRUKTUR SESI INI ================= --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">

    @if($user->isInstruktur())
    <form action="{{ route('instruktur.absensi.store', $jadwal) }}" method="POST"
          class="lg:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        @csrf
        <h3 class="text-sm font-semibold text-gray-800 mb-1">Absensi saya</h3>
        <p class="text-xs text-gray-500 mb-3">Dipakai untuk perhitungan gaji: setiap instruktur yang hadir dicatat satu sesi dengan tarif penuh.</p>

        <div class="flex flex-wrap gap-2 mb-3">
            @foreach($statusList as $kode => [$singkat, $label])
            <label class="cursor-pointer">
                <input type="radio" name="status" value="{{ $kode }}" class="peer sr-only" required
                       @checked($absensiInstruktur?->status === $kode) @disabled(! $bolehAbsenInstruktur)>
                <span class="inline-block px-3 py-1.5 rounded-lg border border-gray-300 text-sm text-gray-700
                             peer-checked:bg-gray-900 peer-checked:text-white peer-checked:border-gray-900
                             peer-disabled:opacity-50 peer-focus-visible:ring-2 peer-focus-visible:ring-gray-400">{{ $label }}</span>
            </label>
            @endforeach
        </div>

        <input type="text" name="keterangan" value="{{ $absensiInstruktur->keterangan ?? '' }}" maxlength="255"
               placeholder="Keterangan (opsional)" @disabled(! $bolehAbsenInstruktur)
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm disabled:bg-gray-50">

        @if($bolehAbsenInstruktur)
        <button class="mt-3 px-4 py-2 bg-gray-900 hover:bg-gray-800 text-white rounded-lg text-sm font-medium">Simpan absensi saya</button>
        @else
        <p class="mt-2 text-xs text-gray-500">Absensi instruktur hanya bisa diisi saat jam pelajaran; di luar itu diubah oleh admin.</p>
        @endif
    </form>
    @endif

    <div class="{{ $user->isInstruktur() ? '' : 'lg:col-span-3' }} bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <h3 class="text-sm font-semibold text-gray-800 mb-3">Instruktur sesi ini</h3>
        <ul class="space-y-2 text-sm">
            <template x-for="i in instruktur" :key="i.id">
                <li class="flex items-center justify-between gap-2">
                    <span class="text-gray-800"><span x-text="i.nama"></span><span x-show="i.saya" class="text-gray-400"> (Anda)</span></span>
                    <span class="text-xs px-2 py-0.5 rounded-full"
                          :class="i.status === 'hadir' ? 'bg-green-50 text-green-700' : (i.status ? 'bg-amber-50 text-amber-700' : 'bg-gray-100 text-gray-500')"
                          x-text="i.status ? i.status.charAt(0).toUpperCase() + i.status.slice(1) : 'Belum absen'"></span>
                </li>
            </template>
            <li x-show="instruktur.length === 0" class="text-gray-500">Belum ada instruktur yang ditugaskan.</li>
        </ul>
    </div>
</div>

{{-- ================= ABSENSI PESERTA ================= --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm">
    <div class="px-5 py-4 border-b flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-sm font-semibold text-gray-800">Absensi peserta</h3>
            <p class="text-xs text-gray-500 mt-0.5">
                <span class="tabular-nums" x-text="terisi() + ' dari ' + peserta.length + ' terisi'"></span>
                · tersimpan otomatis setiap klik
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-xs">
            <span x-show="pembuka.length" x-cloak class="inline-flex items-center gap-1.5 text-gray-600">
                <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                <span x-text="pembuka.join(', ') + ' juga membuka halaman ini'"></span>
            </span>
            <span class="text-gray-400" :class="koneksiPutus && 'text-red-600'"
                  x-text="koneksiPutus ? 'Koneksi terputus, mencoba lagi…' : (sinkronTerakhir ? 'Sinkron ' + sinkronTerakhir : '')"></span>
            <button type="button" x-show="boleh && terisi() < peserta.length" x-cloak @click="tandaiSisaAlfa()"
                    class="px-3 py-1.5 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50">
                Tandai sisanya alfa
            </button>
        </div>
    </div>

    <p x-show="!boleh" x-cloak class="px-5 py-3 text-sm text-gray-600 bg-gray-50 border-b" x-text="alasan || 'Absensi peserta terkunci. Hanya dapat diubah oleh admin.'"></p>
    <p x-show="pesan" x-cloak class="px-5 py-3 text-sm text-red-700 bg-red-50 border-b" x-text="pesan"></p>

    <ul class="divide-y divide-gray-100">
        <template x-for="(p, no) in peserta" :key="p.id">
            <li class="px-5 py-3 transition-colors duration-700" :class="data[p.id]?.kilat && 'bg-yellow-50'">
                <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                    <div class="sm:w-56 min-w-0">
                        <div class="font-medium text-gray-900 truncate"><span class="text-gray-400 tabular-nums mr-1" x-text="(no + 1) + '.'"></span><span x-text="p.nama"></span></div>
                        <div class="text-xs mt-0.5" :class="data[p.id]?.gagal ? 'text-red-600' : 'text-gray-500'" x-text="keteranganBaris(p.id)"></div>
                    </div>

                    <div class="flex gap-1.5" role="radiogroup" :aria-label="'Status ' + p.nama">
                        @foreach($statusList as $kode => [$singkat, $label, $warnaAktif])
                        <button type="button" role="radio" title="{{ $label }}"
                                :aria-checked="data[p.id]?.status === '{{ $kode }}'"
                                :disabled="!boleh || data[p.id]?.menyimpan === true"
                                @click="ubahStatus(p.id, '{{ $kode }}')"
                                class="w-10 h-10 sm:w-9 sm:h-9 rounded-lg border text-sm font-semibold transition disabled:opacity-50 disabled:cursor-not-allowed"
                                :class="data[p.id]?.status === '{{ $kode }}' ? '{{ $warnaAktif }}' : 'bg-white border-gray-300 text-gray-600 hover:bg-gray-50'">
                            {{ $singkat }}
                        </button>
                        @endforeach
                    </div>

                    <input type="text" maxlength="255" placeholder="Keterangan"
                           class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm disabled:bg-gray-50"
                           :disabled="!boleh || !data[p.id]?.status"
                           :value="data[p.id]?.keterangan ?? ''"
                           @focus="fokus = p.id" @blur="fokus = null; simpanKeterangan(p.id, $event.target.value)"
                           @input.debounce.800ms="simpanKeterangan(p.id, $event.target.value)">
                </div>
            </li>
        </template>
        <li x-show="peserta.length === 0" class="px-5 py-10 text-center text-sm text-gray-500">Tidak ada peserta aktif untuk jadwal ini.</li>
    </ul>
</div>

</div>

@push('scripts')
<script>
function absensiLangsung({ peserta, baris, boleh, alasan, urlData, urlSimpan, urlSisaAlfa }) {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const kirim = (url, body) => fetch(url, {
        method: body ? 'POST' : 'GET',
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body: body ? JSON.stringify(body) : undefined,
        credentials: 'same-origin',
    }).then(async (r) => {
        const isi = await r.json().catch(() => ({}));
        if (!r.ok) throw new Error(isi.message || 'Gagal menyimpan (kode ' + r.status + ').');
        return isi;
    });

    return {
        peserta, boleh,
        data: Object.fromEntries(baris.map((b) => [b.id, { ...b }])),
        instruktur: [], pembuka: [], alasan,
        sinkronTerakhir: null, koneksiPutus: false, pesan: null, fokus: null,

        mulai() {
            this.tarik();
            // tarik keadaan terbaru tiap 5 detik selama tab terlihat
            setInterval(() => { if (!document.hidden) this.tarik(); }, 5000);
            document.addEventListener('visibilitychange', () => { if (!document.hidden) this.tarik(); });
        },

        terisi() { return this.peserta.filter((p) => this.data[p.id]?.status).length; },

        keteranganBaris(id) {
            const d = this.data[id];
            if (d?.menyimpan) return 'Menyimpan…';
            if (d?.gagal) return d.gagal;
            if (!d?.status) return 'Belum diisi';
            return '✓ ' + (d.oleh ?? '—') + (d.jam ? ' · ' + d.jam : '');
        },

        terapkan(b, dariOrangLain = false) {
            const lama = this.data[b.id];
            // jangan timpa baris yang sedang disimpan atau sedang diketik keterangannya
            if (lama?.menyimpan || this.fokus === b.id) return;
            const berubah = lama && (lama.status !== b.status || (lama.keterangan ?? '') !== (b.keterangan ?? ''));
            this.data[b.id] = { ...b, kilat: dariOrangLain && berubah };
            if (dariOrangLain && berubah) setTimeout(() => { if (this.data[b.id]) this.data[b.id].kilat = false; }, 1500);
        },

        async tarik() {
            try {
                const k = await kirim(urlData);
                const ada = new Set();
                k.baris.forEach((b) => { ada.add(b.id); this.terapkan(b, true); });
                // baris yang dihapus orang lain
                Object.keys(this.data).forEach((id) => {
                    id = Number(id);
                    if (!ada.has(id) && this.data[id]?.status && !this.data[id].menyimpan && this.fokus !== id) {
                        this.data[id] = { id, status: null };
                    }
                });
                this.instruktur = k.instruktur;
                this.pembuka = k.pembuka;
                this.boleh = k.boleh;
                this.alasan = k.alasan;
                this.sinkronTerakhir = k.waktu;
                this.koneksiPutus = false;
            } catch (e) {
                this.koneksiPutus = true;
            }
        },

        async simpan(id, isian) {
            const sebelum = { ...(this.data[id] ?? { id }) };
            this.data[id] = { ...sebelum, ...isian, menyimpan: true, gagal: null };
            try {
                const k = await kirim(urlSimpan, { id, ...isian });
                this.data[id] = { ...k.baris };
                this.pesan = null;
            } catch (e) {
                this.data[id] = { ...sebelum, gagal: e.message };
                this.pesan = e.message;
            }
        },

        ubahStatus(id, status) {
            // klik status yang sama lagi = batal (kosongkan)
            this.simpan(id, { status: this.data[id]?.status === status ? null : status });
        },

        simpanKeterangan(id, nilai) {
            if (!this.data[id]?.status || (this.data[id].keterangan ?? '') === nilai) return;
            this.simpan(id, { keterangan: nilai });
        },

        async tandaiSisaAlfa() {
            const sisa = this.peserta.length - this.terisi();
            if (!(await mintaKonfirmasi({
                judul: `Tandai ${sisa} peserta sebagai alfa?`,
                teks: 'Semua peserta yang belum diisi akan dicatat tidak hadir (alfa).',
                tombol: 'Ya, tandai alfa',
                jenis: 'peringatan',
            }))) return;
            try {
                const k = await kirim(urlSisaAlfa, {});
                k.baris.forEach((b) => this.terapkan(b));
            } catch (e) { this.pesan = e.message; }
        },
    };
}
</script>
@endpush

@endsection
