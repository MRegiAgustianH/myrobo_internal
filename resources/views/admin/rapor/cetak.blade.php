@use('App\Support\PenilaianRapor')
@php
    $perAspek = PenilaianRapor::perAspek($rapor);
    $hasil = PenilaianRapor::hitung($rapor->skors);
    $semester = ['I' => '1', 'II' => '2'][$rapor->semester?->nama_semester] ?? $rapor->semester?->nama_semester;
    $namaMateri = $rapor->materiRef?->nama_materi ?? $rapor->tugas?->materi?->nama_materi;
    $logoKanan = $template->pathLogoKanan();
    $logoSekolah = $template->tampilkan_logo_sekolah && $rapor->sekolah?->logo && is_file(storage_path('app/public/' . $rapor->sekolah->logo))
        ? storage_path('app/public/' . $rapor->sekolah->logo) : null;
    $aspek = [
        'teknis'   => ['I', $template->label_aspek_teknis ?: 'ASPEK TEKNIS (HARD SKILLS)'],
        'karakter' => ['II', $template->label_aspek_karakter ?: 'ASPEK KARAKTER (SOFT SKILLS)'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Penilaian Ekstrakurikuler – {{ $rapor->peserta?->nama }}</title>
    <style>
        @page {
            size: {{ $template->ukuran_kertas === 'A4' ? '210mm 297mm' : '210mm 330mm' }};
            margin: 10mm 15mm 10mm;
        }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 9.5pt; line-height: 1.3; color: #111; }

        .watermark { position: fixed; top: 24%; left: 27%; width: 46%; opacity: 0.55; z-index: -1; }

        table.kop { width: 100%; border-collapse: collapse; }
        table.kop td { vertical-align: middle; }
        .kop-logo { width: 72px; }
        .judul { font-weight: bold; font-size: 13.5pt; text-align: center; }
        .periode { font-weight: bold; font-size: 11.5pt; text-align: center; margin-top: 4px; }
        .subjudul { font-size: 10pt; text-align: center; margin-top: 2px; }
        hr.kop-garis { border: 0; border-top: 1.2px solid #111; margin: 6px 0 10px; }

        table.identitas { border-collapse: collapse; font-weight: bold; margin-left: 6px; }
        table.identitas td { padding: 1px 4px 1px 0; }

        table.bagian { border-collapse: collapse; font-weight: bold; margin: 10px 0 5px 20px; }
        table.bagian td.no { width: 32px; }

        table.skor { width: 100%; border-collapse: collapse; }
        table.skor th, table.skor td { border: 0.8px solid #333; padding: 3.5px 6px; }
        table.skor th { background: {{ $template->warna }}; color: {{ $template->warnaTeksHeader() }}; font-size: 10.5pt; }
        table.skor td.no, table.skor td.skor { text-align: center; }
        table.skor td.komponen { font-weight: bold; }

        table.hasil { border-collapse: collapse; margin: 2px 0 0 36px; }
        table.hasil td { padding: 1px 0; }
        table.hasil td.titik { width: 16px; }
        table.hasil td.label { width: 150px; }

        .judul-kecil { font-weight: bold; margin-top: 10px; }
        .catatan { text-indent: 36px; text-align: justify; margin-top: 4px; }
        .predikat { margin-top: 3px; }
        .predikat div { margin: 1px 0; }

        table.ttd { width: 100%; margin-top: 22px; }
        .ttd-img { width: 90px; margin: 2px 0; }
        .catatan-kaki { margin-top: 16px; font-size: 8.5pt; color: #444; text-align: center; }
    </style>
</head>
<body>

@if($watermark = $template->pathWatermark())
    <img src="{{ $watermark }}" class="watermark">
@endif

{{-- ================= KOP ================= --}}
<table class="kop">
    <tr>
        <td width="18%">@if($logoSekolah)<img src="{{ $logoSekolah }}" class="kop-logo">@endif</td>
        <td width="64%">
            <div class="judul">{{ $template->judul }}</div>
            @if($template->subjudul)<div class="subjudul">{{ $template->subjudul }}</div>@endif
            <div class="periode">
                Periode Semester {{ $semester }} Tahun Ajaran {{ \App\Models\RaporTemplate::tahunAjaran($rapor->created_at ?? now()) }}
            </div>
        </td>
        <td width="18%" align="right">@if($logoKanan)<img src="{{ $logoKanan }}" style="width: 120px;">@endif</td>
    </tr>
</table>
<hr class="kop-garis">

{{-- ================= IDENTITAS ================= --}}
<table class="identitas">
    <tr><td>Nama Siswa</td><td>: {{ $rapor->peserta?->nama }}</td></tr>
    <tr><td>Kelas</td><td>: {{ $rapor->peserta?->kelas ?: '-' }}</td></tr>
    @if($namaMateri)
    <tr><td>{{ $template->label_level ?: 'Level' }}</td><td>: {{ $namaMateri }}</td></tr>
    @endif
</table>

{{-- ================= ASPEK ================= --}}
@foreach($aspek as $kode => [$romawi, $judulAspek])
    @continue(! $perAspek->has($kode))
    <table class="bagian"><tr><td class="no">{{ $romawi }}.</td><td>{{ $judulAspek }}</td></tr></table>
    <table class="skor">
        <thead>
            <tr>
                <th width="7%">No.</th>
                <th width="25%">Komponen Penilaian</th>
                <th>Keterangan</th>
                <th width="10%">Score</th>
            </tr>
        </thead>
        <tbody>
            @foreach($perAspek[$kode]->values() as $i => $s)
            <tr>
                <td class="no">{{ $i + 1 }}</td>
                <td class="komponen">{{ $s->nama }}</td>
                <td>{{ $s->keterangan }}</td>
                <td class="skor">{{ $s->skor }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
@endforeach

{{-- ================= HASIL AKHIR ================= --}}
<table class="bagian"><tr><td class="no">III.</td><td>{{ $template->label_hasil ?: 'HASIL AKHIR' }}</td></tr></table>
<table class="hasil">
    @if($hasil['teknis'] !== null)<tr><td class="titik">&bull;</td><td class="label">Rata-rata Score Teknis</td><td>: {{ PenilaianRapor::angka($hasil['teknis']) }}</td></tr>@endif
    @if($hasil['karakter'] !== null)<tr><td class="titik">&bull;</td><td class="label">Rata-rata Score Karakter</td><td>: {{ PenilaianRapor::angka($hasil['karakter']) }}</td></tr>@endif
    <tr><td class="titik">&bull;</td><td class="label">Nilai Akhir</td><td>: {{ PenilaianRapor::angka($hasil['akhir']) }}@if($hasil['predikat']) ({{ $hasil['predikat'] }})@endif</td></tr>
</table>

{{-- ================= CATATAN ================= --}}
@if(filled($rapor->kesimpulan))
<div class="judul-kecil">{{ $template->label_kesimpulan ?: 'Catatan Instruktur' }} :</div>
<div class="catatan">{{ $rapor->kesimpulan }}</div>
@endif

{{-- ================= PREDIKAT ================= --}}
@if($template->tampilkan_predikat)
<div class="judul-kecil">Kategori Predikat :</div>
<div class="predikat">
    @foreach(PenilaianRapor::PREDIKAT as $idx => [$huruf, $batas, $ket])
        @continue($huruf === 'D')
        @php $atas = $idx === 0 ? 100 : PenilaianRapor::PREDIKAT[$idx - 1][1] - 1; @endphp
        <div>{{ $huruf }} ( {{ $batas }} – {{ $atas }} ) : {{ $ket }}</div>
    @endforeach
</div>
@endif

{{-- ================= PENANDATANGAN (opsional) ================= --}}
@if(filled($template->nama_penandatangan))
<table class="ttd">
    <tr>
        <td width="60%"></td>
        <td width="40%" align="center">
            {{ $template->kota ? $template->kota . ', ' : '' }}{{ now()->translatedFormat('d F Y') }}<br>
            @if($template->jabatan_penandatangan){{ $template->jabatan_penandatangan }}<br>@endif
            @if($ttd = $template->pathTtd())<img src="{{ $ttd }}" class="ttd-img"><br>@else<br><br><br>@endif
            <strong>{{ $template->nama_penandatangan }}</strong>
        </td>
    </tr>
</table>
@endif

@if($template->catatan_kaki)
<div class="catatan-kaki">{{ $template->catatan_kaki }}</div>
@endif

</body>
</html>
