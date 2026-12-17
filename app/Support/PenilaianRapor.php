<?php

namespace App\Support;

use App\Models\KomponenPenilaian;
use App\Models\Rapor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Perhitungan & penyimpanan rapor format skor.
 *
 * - Rata-rata per aspek = jumlah skor ÷ jumlah komponen aspek itu.
 * - Nilai akhir = rata-rata dari rata-rata aspek yang terisi.
 * - Semua angka DIPOTONG ke 2 desimal (bukan dibulatkan), sesuai contoh: 88,875 → 88,87.
 * - Predikat dari nilai akhir.
 */
final class PenilaianRapor
{
    /** [huruf, batas bawah, keterangan] dari tertinggi */
    public const PREDIKAT = [
        ['A', 86, 'Sangat kompeten (Menguasai Teknik & memiliki kepemimpinan yang baik)'],
        ['B', 71, 'Kompeten (Menguasai Teknik dengan baik dan kooperatif)'],
        ['C', 60, 'Cukup kompeten (Memahami dasar-dasar namun perlu bimbingan lanjut)'],
        ['D', 0,  'Belum kompeten (Perlu bimbingan intensif)'],
    ];

    /**
     * @param  iterable<array{aspek: string, skor: int}|object>  $skors
     * @return array{teknis: ?float, karakter: ?float, akhir: ?float, predikat: ?string}
     */
    public static function hitung(iterable $skors): array
    {
        $perAspek = collect($skors)->groupBy(fn ($s) => data_get($s, 'aspek'));

        $rata = fn (string $aspek) => $perAspek->has($aspek)
            ? self::potong($perAspek[$aspek]->avg(fn ($s) => (float) data_get($s, 'skor')))
            : null;

        $teknis = $rata('teknis');
        $karakter = $rata('karakter');
        $terisi = array_filter([$teknis, $karakter], fn ($v) => $v !== null);
        $akhir = $terisi ? self::potong(array_sum($terisi) / count($terisi)) : null;

        return [
            'teknis'   => $teknis,
            'karakter' => $karakter,
            'akhir'    => $akhir,
            'predikat' => $akhir === null ? null : self::predikat($akhir),
        ];
    }

    public static function predikat(float $nilai): string
    {
        foreach (self::PREDIKAT as [$huruf, $batas]) {
            if ($nilai >= $batas) {
                return $huruf;
            }
        }

        return 'D';
    }

    /** Potong (bukan bulatkan) ke 2 desimal; toleransi kecil untuk galat float (mis. 89,25 tersimpan 89,2499999). */
    public static function potong(float $nilai): float
    {
        return floor(round($nilai * 100, 6)) / 100;
    }

    /** Format Indonesia: 88.5 → "88,50" */
    public static function angka(?float $nilai): string
    {
        return $nilai === null ? '—' : number_format($nilai, 2, ',', '.');
    }

    /**
     * Simpan skor rapor: semua komponen aktif wajib diisi 0–100.
     * Nilai akhir & predikat dihitung di sini, tidak pernah dari isian form.
     *
     * @param  array<int|string, mixed>  $isian  [komponen_id => skor]
     */
    public static function simpan(Rapor $rapor, array $isian): void
    {
        $komponen = KomponenPenilaian::aktif()->urut()->get();

        $galat = [];
        foreach ($komponen as $k) {
            $nilai = $isian[$k->id] ?? null;
            if ($nilai === null || $nilai === '' || ! is_numeric($nilai) || (int) $nilai != $nilai || $nilai < 0 || $nilai > 100) {
                $galat["skor.{$k->id}"] = "Skor {$k->nama} wajib diisi angka bulat 0–100.";
            }
        }
        if ($komponen->isEmpty()) {
            $galat['skor'] = 'Belum ada komponen penilaian aktif. Atur di menu Template Rapor.';
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        DB::transaction(function () use ($rapor, $komponen, $isian) {
            $rapor->skors()->delete();

            $baris = $komponen->map(fn (KomponenPenilaian $k) => [
                'komponen_penilaian_id' => $k->id,
                'aspek'      => $k->aspek,
                'nama'       => $k->nama,
                'keterangan' => $k->keterangan,
                'urutan'     => $k->urutan,
                'skor'       => (int) $isian[$k->id],
            ]);
            $rapor->skors()->createMany($baris->all());

            $hasil = self::hitung($baris);
            $rapor->forceFill([
                'format'      => Rapor::FORMAT_SKOR,
                'nilai_angka' => $hasil['akhir'],
                'nilai_akhir' => $hasil['predikat'],
            ])->save();
        });
    }

    /** Skor rapor yang dikelompokkan per aspek, siap ditampilkan. */
    public static function perAspek(Rapor $rapor): Collection
    {
        return $rapor->skors->sortBy([['urutan', 'asc'], ['id', 'asc']])->groupBy('aspek');
    }
}
