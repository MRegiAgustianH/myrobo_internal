<?php

namespace App\Support;

use App\Models\Jadwal;
use App\Models\Keuangan;
use App\Models\Pembayaran;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Periode yang dipilih di filter dashboard: satu bulan, atau satu tahun penuh (bulan = null).
 * Dibaca dari ?bulan=11&tahun=2026 atau ?bulan=semua&tahun=2026. Input yang tidak valid
 * atau di masa depan dinormalkan ke bulan ini, jadi halaman tidak pernah error karena URL.
 */
final class Periode
{
    public const SEMUA = 'semua';

    private const TAHUN_MIN = 2000;

    private function __construct(
        public readonly int $tahun,
        public readonly ?int $bulan,
    ) {}

    public static function bulanIni(): self
    {
        return new self(now()->year, now()->month);
    }

    public static function dariRequest(Request $request): self
    {
        $tahun = $request->query('tahun');
        $bulan = $request->query('bulan');

        if (! is_string($tahun) || ! ctype_digit($tahun) || ! is_string($bulan)) {
            return self::bulanIni();
        }

        $tahun = (int) $tahun;
        if ($tahun < self::TAHUN_MIN || $tahun > now()->year) {
            return self::bulanIni();
        }

        if ($bulan === self::SEMUA) {
            return new self($tahun, null);
        }

        if (! ctype_digit($bulan) || (int) $bulan < 1 || (int) $bulan > 12) {
            return self::bulanIni();
        }

        $periode = new self($tahun, (int) $bulan);

        return $periode->awal()->greaterThan(now()) ? self::bulanIni() : $periode;
    }

    public function setahun(): bool
    {
        return $this->bulan === null;
    }

    /** Periode bawaan (bulan berjalan), dipakai untuk menyembunyikan tombol "Bulan ini". */
    public function sekarang(): bool
    {
        return $this->tahun === now()->year && $this->bulan === now()->month;
    }

    public function awal(): CarbonImmutable
    {
        return CarbonImmutable::create($this->tahun, $this->bulan ?? 1, 1)->startOfDay();
    }

    public function akhir(): CarbonImmutable
    {
        return $this->setahun() ? $this->awal()->endOfYear() : $this->awal()->endOfMonth();
    }

    public function label(): string
    {
        return $this->setahun() ? (string) $this->tahun : $this->awal()->translatedFormat('F Y');
    }

    /** Awal bulan untuk sumbu chart tren, dari yang terlama. */
    public function bulanGrafik(): array
    {
        if (! $this->setahun()) {
            return collect(range(5, 0))->map(fn ($i) => $this->awal()->subMonths($i))->all();
        }

        // tahun berjalan: berhenti di bulan ini, bukan menampilkan bulan depan yang pasti kosong
        $terakhir = $this->tahun === now()->year ? now()->month : 12;

        return collect(range(1, $terakhir))->map(fn ($b) => CarbonImmutable::create($this->tahun, $b, 1))->all();
    }

    public function judulTren(): string
    {
        if (! $this->setahun()) {
            return '6 bulan s.d. ' . $this->label();
        }

        $bulan = $this->bulanGrafik();

        return $bulan[0]->translatedFormat('F') . '–' . end($bulan)->translatedFormat('F') . ' ' . $this->tahun;
    }

    /** @return array{bulan: int|string, tahun: int} */
    public function query(): array
    {
        return ['bulan' => $this->bulan ?? self::SEMUA, 'tahun' => $this->tahun];
    }

    /** @return int[] tahun yang bisa dipilih, terbaru dulu */
    public static function pilihanTahun(): array
    {
        $tertua = collect([
            Keuangan::min('tanggal'),
            Jadwal::min('tanggal_mulai'),
            Pembayaran::min('tahun'),
        ])->filter()->map(fn ($v) => (int) substr((string) $v, 0, 4))->filter(fn ($t) => $t >= self::TAHUN_MIN)->min();

        $sekarang = now()->year;

        return range($sekarang, min($tertua ?? $sekarang, $sekarang));
    }
}
