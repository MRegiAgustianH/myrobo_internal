<?php

namespace App\Support;

use App\Models\AbsensiInstruktur;
use App\Models\User;

/**
 * Perhitungan gaji instruktur per bulan.
 *
 * Aturan:
 * - dihitung dari absensi instruktur berstatus "hadir";
 * - sesi dari jadwal yang dibatalkan tidak dibayar;
 * - setiap instruktur yang hadir mendapat tarif penuh sesi itu, termasuk bila
 *   beberapa instruktur mengajar jadwal yang sama (gaji = jumlah hadir × tarif).
 *
 * Dipakai halaman gaji DAN proses bayar, supaya angka yang ditampilkan = yang dibayarkan.
 */
final class HitungGaji
{
    /**
     * @return array{total_hadir: int, total_gaji: int, tarif_valid: bool, tanpa_tarif: array, rincian: string[]}
     */
    public static function untuk(User $instruktur, int $bulan, int $tahun): array
    {
        $absensis = AbsensiInstruktur::with(['jadwal.sekolah', 'jadwal.homePrivate'])
            ->where('instruktur_id', $instruktur->id)
            ->where('status', 'hadir')
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->whereHas('jadwal', fn ($q) => $q->where(fn ($w) => $w->whereNull('status')->orWhere('status', '!=', 'dibatalkan')))
            ->get();

        $total = 0;
        $tarifValid = true;
        $tanpaTarif = [];
        $rincian = [];

        foreach ($absensis as $absen) {
            $jadwal = $absen->jadwal;
            $tarif = $jadwal->tarifInstruktur();
            if ($tarif === 0) {
                $tarifValid = false;
                // catat apa yang tarifnya kosong supaya admin tahu harus mengatur yang mana
                $kunciTarif = $jadwal->jenis_jadwal === 'sekolah' ? 'sekolah-' . $jadwal->sekolah_id : 'home_private-' . $jadwal->home_private_id;
                $tanpaTarif[$kunciTarif] = [
                    'jenis' => $jadwal->jenis_jadwal,
                    'id'    => $jadwal->jenis_jadwal === 'sekolah' ? $jadwal->sekolah_id : $jadwal->home_private_id,
                    'nama'  => $jadwal->jenis_jadwal === 'sekolah'
                        ? ($jadwal->sekolah?->nama_sekolah ?? 'Sekolah')
                        : ($jadwal->homePrivate?->nama_peserta ?? 'Home Private'),
                ];
            }

            $total += $tarif;

            $key = $jadwal->jenis_jadwal === 'sekolah'
                ? 'Sekolah: ' . ($jadwal->sekolah?->nama_sekolah ?? 'Sekolah')
                : 'Private: ' . ($jadwal->homePrivate?->nama_peserta ?? 'Home Private');

            $rincian[$key] ??= ['count' => 0, 'subtotal' => 0];
            $rincian[$key]['count']++;
            $rincian[$key]['subtotal'] += $tarif;
        }

        $teks = [];
        foreach ($rincian as $k => $v) {
            $teks[] = "{$k} ({$v['count']}x) : Rp " . number_format($v['subtotal'], 0, ',', '.');
        }

        return [
            'total_hadir' => $absensis->count(),
            'total_gaji'  => $total,
            'tarif_valid' => $tarifValid,
            'tanpa_tarif' => array_values($tanpaTarif),
            'rincian'     => $teks,
        ];
    }
}
