<?php

namespace App\Support;

use App\Models\Absensi;
use App\Models\Cabang;
use App\Models\Keuangan;
use App\Models\Pembayaran;
use App\Models\Rapor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Data untuk chart dashboard. Setiap fungsi menerima batas cabang/sekolah
 * yang sudah ditentukan oleh controller, jadi data cabang lain tidak ikut,
 * dan periode dari filter dashboard (bawaan: bulan ini).
 */
final class DataGrafik
{

    private static function labelBulan(array $bulan): array
    {
        return array_map(fn (CarbonImmutable $b) => $b->translatedFormat('M Y'), $bulan);
    }

    /**
     * Kas masuk vs keluar per bulan, untuk bulan-bulan tren periode.
     * @return array{label: string[], masuk: int[], keluar: int[]}
     */
    public static function arusKas(?int $cabangId = null, ?int $sekolahId = null, ?Periode $periode = null): array
    {
        $periode ??= Periode::bulanIni();
        $bulan = $periode->bulanGrafik();

        $baris = Keuangan::query()
            ->when($cabangId, fn (Builder $q) => $q->where('cabang_id', $cabangId))
            ->when($sekolahId, fn (Builder $q) => $q->where('sekolah_id', $sekolahId))
            ->whereBetween('tanggal', [$bulan[0]->toDateString(), $periode->akhir()->toDateString()])
            ->selectRaw('YEAR(tanggal) as th, MONTH(tanggal) as bl, tipe, SUM(jumlah) as total')
            ->groupBy('th', 'bl', 'tipe')
            ->get()
            ->groupBy(fn ($r) => sprintf('%04d-%02d', $r->th, $r->bl));

        $masuk = $keluar = [];
        foreach ($bulan as $b) {
            $data = $baris->get($b->format('Y-m'), collect());
            $masuk[]  = (int) $data->where('tipe', 'masuk')->sum('total');
            $keluar[] = (int) $data->where('tipe', 'keluar')->sum('total');
        }

        return ['label' => self::labelBulan($bulan), 'masuk' => $masuk, 'keluar' => $keluar];
    }

    /**
     * Persentase kehadiran peserta per bulan (hadir / semua catatan absensi).
     * Bulan tanpa absensi bernilai null supaya garis terputus, bukan jatuh ke 0%.
     * @return array{label: string[], persen: array<int, float|null>, jumlah: int[]}
     */
    public static function kehadiran(?int $cabangId = null, ?int $sekolahId = null, ?Periode $periode = null): array
    {
        $periode ??= Periode::bulanIni();
        $bulan = $periode->bulanGrafik();

        $baris = Absensi::query()
            ->join('jadwals', 'jadwals.id', '=', 'absensis.jadwal_id')
            ->when($cabangId, fn (Builder $q) => $q->where('jadwals.cabang_id', $cabangId))
            ->when($sekolahId, fn (Builder $q) => $q->where('jadwals.sekolah_id', $sekolahId))
            ->whereBetween('absensis.tanggal', [$bulan[0]->toDateString(), $periode->akhir()->toDateString()])
            // baris yang pesertanya sudah dihapus (peserta_id & home_private_id kosong) tidak dihitung
            ->where(fn (Builder $q) => $q->whereNotNull('absensis.peserta_id')->orWhereNotNull('absensis.home_private_id'))
            ->selectRaw("YEAR(absensis.tanggal) as th, MONTH(absensis.tanggal) as bl,
                         COUNT(*) as total, SUM(absensis.status = 'hadir') as hadir")
            ->groupBy('th', 'bl')
            ->get()
            ->keyBy(fn ($r) => sprintf('%04d-%02d', $r->th, $r->bl));

        $persen = $jumlah = [];
        foreach ($bulan as $b) {
            $r = $baris->get($b->format('Y-m'));
            $jumlah[] = (int) ($r->total ?? 0);
            $persen[] = $r && $r->total > 0 ? round($r->hadir / $r->total * 100, 1) : null;
        }

        return ['label' => self::labelBulan($bulan), 'persen' => $persen, 'jumlah' => $jumlah];
    }

    /**
     * Status pembayaran pada periode (per bulan: tagihan bulan itu; setahun: semua tagihan tahun itu).
     * @return array{lunas: int, belum: int, total: int, persen: float|null}
     */
    public static function pembayaran(?int $cabangId = null, ?int $sekolahId = null, ?Periode $periode = null): array
    {
        $periode ??= Periode::bulanIni();

        $hitung = Pembayaran::query()
            ->where('tahun', $periode->tahun)
            ->when($periode->bulan, fn (Builder $q) => $q->where('bulan', $periode->bulan))
            ->when($sekolahId, fn (Builder $q) => $q->where('sekolah_id', $sekolahId))
            ->when($cabangId, fn (Builder $q) => $q->where(fn ($w) => $w
                ->whereHas('sekolah', fn ($s) => $s->where('cabang_id', $cabangId))
                ->orWhereHas('homePrivate', fn ($h) => $h->where('cabang_id', $cabangId))))
            ->selectRaw("SUM(status = 'lunas') as lunas, SUM(status = 'belum') as belum")
            ->first();

        $lunas = (int) ($hitung->lunas ?? 0);
        $belum = (int) ($hitung->belum ?? 0);
        $total = $lunas + $belum;

        return [
            'lunas'  => $lunas,
            'belum'  => $belum,
            'total'  => $total,
            'persen' => $total > 0 ? round($lunas / $total * 100) : null,
        ];
    }

    /**
     * Kas masuk per cabang pada periode (untuk superadmin).
     * @return array{label: string[], nilai: int[]}
     */
    public static function kasMasukPerCabang(?Periode $periode = null): array
    {
        $periode ??= Periode::bulanIni();

        $cabangs = Cabang::orderBy('nama_cabang')->get(['id', 'nama_cabang']);
        $total = Keuangan::query()
            ->where('tipe', 'masuk')
            ->whereBetween('tanggal', [$periode->awal()->toDateString(), $periode->akhir()->toDateString()])
            ->selectRaw('cabang_id, SUM(jumlah) as total')
            ->groupBy('cabang_id')
            ->pluck('total', 'cabang_id');

        return [
            'label' => $cabangs->pluck('nama_cabang')->all(),
            'nilai' => $cabangs->map(fn ($c) => (int) ($total[$c->id] ?? 0))->all(),
        ];
    }

    /**
     * Jumlah rapor per status.
     * @return array{label: string[], nilai: int[]}
     */
    public static function statusRapor(?int $cabangId = null): array
    {
        $status = [
            'draft'     => 'Draf',
            'submitted' => 'Menunggu validasi',
            'revision'  => 'Perlu revisi',
            'approved'  => 'Disetujui',
        ];

        $hitung = Rapor::query()
            ->when($cabangId, fn (Builder $q) => $q->whereHas('tugas', fn ($t) => $t->where('cabang_id', $cabangId)))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'label' => array_values($status),
            'nilai' => array_map(fn ($kode) => (int) ($hitung[$kode] ?? 0), array_keys($status)),
        ];
    }
}
