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
 * - bila beberapa instruktur hadir di sesi yang sama, tarif sesi itu DIBAGI RATA
 *   (dibulatkan ke rupiah terdekat).
 *
 * Dipakai halaman gaji DAN proses bayar, supaya angka yang ditampilkan = yang dibayarkan.
 */
final class HitungGaji
{
    /**
     * @return array{total_hadir: int, total_gaji: int, tarif_valid: bool, sesi_dibagi: int, tanpa_tarif: array, rincian: string[]}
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

        // jumlah instruktur yang hadir per (jadwal, tanggal), dihitung sekali
        $jumlahHadir = AbsensiInstruktur::query()
            ->where('status', 'hadir')
            ->whereIn('jadwal_id', $absensis->pluck('jadwal_id')->unique())
            ->selectRaw('jadwal_id, tanggal, COUNT(*) as n')
            ->groupBy('jadwal_id', 'tanggal')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->jadwal_id . '|' . substr((string) $r->tanggal, 0, 10) => (int) $r->n]);

        $total = 0;
        $tarifValid = true;
        $tanpaTarif = [];
        $sesiDibagi = 0;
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

            $n = max(1, $jumlahHadir[$absen->jadwal_id . '|' . $absen->tanggal->toDateString()] ?? 1);
            $bagian = (int) round($tarif / $n);
            if ($n > 1) {
                $sesiDibagi++;
            }

            $total += $bagian;

            $key = $jadwal->jenis_jadwal === 'sekolah'
                ? 'Sekolah: ' . ($jadwal->sekolah?->nama_sekolah ?? 'Sekolah')
                : 'Private: ' . ($jadwal->homePrivate?->nama_peserta ?? 'Home Private');

            $rincian[$key] ??= ['count' => 0, 'subtotal' => 0, 'dibagi' => 0];
            $rincian[$key]['count']++;
            $rincian[$key]['subtotal'] += $bagian;
            $rincian[$key]['dibagi'] += $n > 1 ? 1 : 0;
        }

        $teks = [];
        foreach ($rincian as $k => $v) {
            $catatan = $v['dibagi'] ? " ({$v['dibagi']} sesi dibagi dengan instruktur lain)" : '';
            $teks[] = "{$k} ({$v['count']}x) : Rp " . number_format($v['subtotal'], 0, ',', '.') . $catatan;
        }

        return [
            'total_hadir' => $absensis->count(),
            'total_gaji'  => $total,
            'tarif_valid' => $tarifValid,
            'sesi_dibagi' => $sesiDibagi,
            'tanpa_tarif' => array_values($tanpaTarif),
            'rincian'     => $teks,
        ];
    }
}
