@use('App\Support\PenilaianRapor')
@php
    $rapor = $rapor ?? null;
    $readonly = $readonly ?? false;
@endphp

{{-- Form penilaian skor; dipakai instruktur saat mengisi rapor dari penugasan. --}}
@php
    $komponens = \App\Models\KomponenPenilaian::aktif()->urut()->get();
    // skor tersimpan per komponen (rapor format lama belum punya skor)
    $skorTersimpan = $rapor ? $rapor->skors()->pluck('skor', 'komponen_penilaian_id') : collect();
    $skorAwal = $komponens->mapWithKeys(fn ($k) => [$k->id => old("skor.{$k->id}", $skorTersimpan[$k->id] ?? '')]);
    $aspekKomponen = $komponens->mapWithKeys(fn ($k) => [$k->id => $k->aspek]);
@endphp

{{-- ================= CATATAN REVISI ================= --}}
@if($rapor && ($rapor->status === 'revision' || $rapor->catatan_revisi))
<div class="mb-6 bg-red-50 border border-red-200 rounded-2xl p-5 text-sm">
    <p class="font-semibold text-red-700 mb-1">Catatan revisi dari admin</p>
    <p class="text-gray-700 leading-relaxed">{{ $rapor->catatan_revisi }}</p>
</div>
@endif

@if($rapor && $rapor->formatLama())
<div class="mb-6 bg-amber-50 border border-amber-200 rounded-2xl p-4 text-sm text-amber-800">
    Rapor ini dinilai dengan format lama (C/B/SB). Menyimpan form ini akan menggantinya dengan penilaian skor format baru.
</div>
@endif

@if($errors->any())
<div class="mb-6 bg-red-50 border border-red-200 rounded-2xl p-4 text-sm text-red-700">
    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
</div>
@endif

<div class="space-y-6"
     x-data="penilaianSkor(@js($skorAwal), @js($aspekKomponen))">

{{-- ================= MATERI ================= --}}
<div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm">
    <label class="block text-sm font-medium text-gray-700 mb-1">Level / materi</label>
    @if(!empty($materiTerkunci))
        {{-- materi ditetapkan di penugasan rapor: sama untuk seluruh kelas --}}
        <input type="hidden" name="materi_id" value="{{ $materiTerkunci->id }}">
        <div class="w-full md:w-1/2 border rounded-xl px-4 py-2 text-sm bg-gray-50 text-gray-800">{{ $materiTerkunci->nama_materi }}</div>
        <p class="text-xs text-gray-500 mt-1">Ditetapkan di penugasan rapor.</p>
    @else
        <select name="materi_id" required @disabled($readonly)
                class="w-full md:w-1/2 border rounded-xl px-4 py-2 text-sm">
            <option value="">Pilih materi</option>
            @foreach($materis as $m)
                <option value="{{ $m->id }}" @selected(old('materi_id', $rapor->materi_id ?? '') == $m->id)>{{ $m->nama_materi }}</option>
            @endforeach
        </select>
    @endif
</div>

{{-- ================= SKOR PER ASPEK ================= --}}
@foreach(\App\Models\KomponenPenilaian::ASPEK as $kodeAspek => $namaAspek)
    @php $daftar = $komponens->where('aspek', $kodeAspek); @endphp
    @continue($daftar->isEmpty())
    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-3 border-b flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-800">{{ $namaAspek }}</h3>
            <span class="text-xs text-gray-500">Rata-rata: <strong class="text-gray-900 tabular-nums" x-text="tampil(rata('{{ $kodeAspek }}'))"></strong></span>
        </div>
        <div class="divide-y divide-gray-100">
            @foreach($daftar as $k)
            <div class="px-6 py-3 flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900">{{ $k->nama }}</p>
                    <p class="text-xs text-gray-500">{{ $k->keterangan }}</p>
                </div>
                <input type="number" name="skor[{{ $k->id }}]" min="0" max="100" step="1" inputmode="numeric" required
                       x-model="skor[{{ $k->id }}]" @readonly($readonly)
                       class="w-full sm:w-24 border rounded-xl px-3 py-2 text-sm text-center tabular-nums
                              {{ $errors->has("skor.{$k->id}") ? 'border-red-400 bg-red-50' : 'border-gray-300' }}"
                       placeholder="0–100" aria-label="Skor {{ $k->nama }}">
            </div>
            @endforeach
        </div>
    </div>
@endforeach

@if($komponens->isEmpty())
<div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-sm text-amber-800">
    Belum ada komponen penilaian aktif. Minta superadmin mengaturnya di menu Template Rapor.
</div>
@endif

{{-- ================= HASIL (dihitung otomatis) ================= --}}
<div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm flex-1">
            <div><dt class="text-gray-500 text-xs">Rata-rata teknis</dt><dd class="text-lg font-semibold tabular-nums" x-text="tampil(rata('teknis'))"></dd></div>
            <div><dt class="text-gray-500 text-xs">Rata-rata karakter</dt><dd class="text-lg font-semibold tabular-nums" x-text="tampil(rata('karakter'))"></dd></div>
            <div><dt class="text-gray-500 text-xs">Nilai akhir</dt><dd class="text-lg font-semibold tabular-nums" x-text="tampil(akhir())"></dd></div>
            <div><dt class="text-gray-500 text-xs">Predikat</dt><dd class="text-lg font-semibold" x-text="predikat() ?? '—'"></dd></div>
        </dl>
        @unless($readonly)
        <div class="flex items-center gap-2 text-sm">
            <input type="number" min="0" max="100" x-model="isiSemua" placeholder="mis. 85"
                   class="w-20 border border-gray-300 rounded-lg px-2 py-1.5 text-center">
            <button type="button" @click="terapkanSemua()" class="px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-50">Isi semua</button>
        </div>
        @endunless
    </div>
    <p class="text-xs text-gray-500 mt-3">
        Nilai akhir = rata-rata kedua aspek, dua desimal dipotong. Predikat: A 86–100 · B 71–85 · C 60–70 · D di bawah 60.
    </p>
</div>

{{-- ================= CATATAN ================= --}}
<div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm">
    <label class="block text-sm font-medium text-gray-700 mb-1">Catatan instruktur</label>
    <textarea name="kesimpulan" rows="4" maxlength="2000" @readonly($readonly)
              class="w-full border border-gray-300 rounded-xl px-4 py-2 text-sm"
              placeholder="Perkembangan, kekuatan, dan saran untuk ananda…">{{ old('kesimpulan', $rapor->kesimpulan ?? '') }}</textarea>
</div>

</div>

<script>
function penilaianSkor(awal, aspekKomponen) {
    // sama dengan App\Support\PenilaianRapor::potong(): potong (bukan bulatkan) ke 2 desimal
    const potong = (x) => Math.floor(Math.round(x * 100 * 1e6) / 1e6) / 100;
    const predikat = @js(array_map(fn ($p) => [$p[0], $p[1]], PenilaianRapor::PREDIKAT));

    return {
        skor: { ...awal },
        isiSemua: '',
        nilai(aspek) {
            return Object.entries(this.skor)
                .filter(([id, v]) => aspekKomponen[id] === aspek && v !== '' && v !== null)
                .map(([, v]) => Number(v));
        },
        rata(aspek) {
            const n = this.nilai(aspek);
            const total = Object.values(aspekKomponen).filter((a) => a === aspek).length;
            // rata-rata baru tampil setelah semua komponen aspek itu terisi
            return n.length && n.length === total ? potong(n.reduce((a, b) => a + b, 0) / n.length) : null;
        },
        akhir() {
            const ada = ['teknis', 'karakter'].filter((a) => Object.values(aspekKomponen).includes(a));
            const r = ada.map((a) => this.rata(a));
            return r.length && r.every((v) => v !== null) ? potong(r.reduce((a, b) => a + b, 0) / r.length) : null;
        },
        predikat() {
            const v = this.akhir();
            if (v === null) return null;
            return (predikat.find(([, batas]) => v >= batas) ?? ['D'])[0];
        },
        tampil(v) {
            return v === null ? '—' : v.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        terapkanSemua() {
            const v = Number(this.isiSemua);
            if (this.isiSemua === '' || v < 0 || v > 100) return;
            Object.keys(this.skor).forEach((id) => { this.skor[id] = v; });
        },
    };
}
</script>
