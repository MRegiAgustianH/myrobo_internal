<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Komponen yang dinilai di rapor format skor; satu daftar untuk semua materi. */
class KomponenPenilaian extends Model
{
    use \App\Models\Concerns\CatatAktivitas;

    public const ASPEK = [
        'teknis'   => 'Aspek Teknis',
        'karakter' => 'Aspek Karakter',
    ];

    protected $fillable = ['aspek', 'nama', 'keterangan', 'urutan', 'aktif'];

    protected $casts = [
        'aktif'  => 'boolean',
        'urutan' => 'integer',
    ];

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('aktif', true);
    }

    public function scopeUrut(Builder $q): Builder
    {
        return $q->orderByRaw("FIELD(aspek, 'teknis', 'karakter')")->orderBy('urutan')->orderBy('id');
    }

    public function labelAktivitas(): string
    {
        return (self::ASPEK[$this->aspek] ?? $this->aspek) . ': ' . $this->nama;
    }
}
