<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Keuangan extends Model
{
    use \App\Models\Concerns\CatatAktivitas;

    protected $fillable = [
        'cabang_id',
        'tanggal',
        'tipe',
        'kategori',
        'periode',
        'deskripsi',
        'jumlah',
        'sekolah_id',
        'sumber_id',
        'sumber_type',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function cabang()
    {
        return $this->belongsTo(Cabang::class);
    }

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function labelAktivitas(): string
    {
        return "{$this->tipe} {$this->kategori}, " . optional($this->tanggal)->format('d/m/Y')
            . ', Rp ' . number_format((float) $this->jumlah, 0, ',', '.');
    }

    /** Kas masuk dari pembayaran sudah tercatat di log pembayaran; jangan dobel. */
    public function perluDicatat(string $aksi): bool
    {
        return $this->sumber_type !== Pembayaran::class;
    }
}
