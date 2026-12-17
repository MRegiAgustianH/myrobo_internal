<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    use \App\Models\Concerns\CatatAktivitas;

    protected $fillable = [
        'peserta_id',
        'home_private_id',
        'sekolah_id',
        'jenis_peserta',
        'tanggal_bayar',
        'bulan',
        'tahun',
        'periode',
        'semester',
        'tahun_ajaran',
        'jumlah',
        'status',
    ];

    protected $casts = [
        'tanggal_bayar' => 'date',
    ];

    public function peserta()
    {
        return $this->belongsTo(Peserta::class);
    }

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function homePrivate()
    {
        return $this->belongsTo(HomePrivate::class);
    }

    public function isSekolah()
    {
        return $this->jenis_peserta === 'sekolah';
    }

    public function isHomePrivate()
    {
        return $this->jenis_peserta === 'home_private';
    }

    public function isPeriode(): bool
    {
        return !is_null($this->periode);
    }

    public function nominal()
    {
        if ($this->isHomePrivate()) {
            return 450000;
        }

        return $this->sekolah?->nominal_pembayaran ?? 150000;
    }

    public function labelPeriode(): string
    {
        if (!$this->isPeriode()) {
            return 'Bulanan';
        }

        $sem = $this->semester === 'ganjil' ? 'Ganjil' : 'Genap';

        return "TA {$this->tahun_ajaran} - {$sem} - Periode {$this->periode}";
    }

    public function labelAktivitas(): string
    {
        $nama = $this->peserta?->nama ?? $this->homePrivate?->nama_peserta ?? '#' . $this->id;
        $periode = $this->periode
            ? "TA {$this->tahun_ajaran} {$this->semester} periode {$this->periode}"
            : \Carbon\Carbon::create()->month((int) $this->bulan)->translatedFormat('F') . " {$this->tahun}";

        return "{$nama}, {$periode} ({$this->status}"
            . ($this->jumlah ? ', Rp ' . number_format($this->jumlah, 0, ',', '.') : '') . ')';
    }

    /** Baris "belum bayar" dibuat otomatis untuk semua peserta; yang penting dicatat adalah perubahannya. */
    public function perluDicatat(string $aksi): bool
    {
        return ! ($aksi === 'dibuat' && $this->status === 'belum');
    }
}
