<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Aset extends Model
{
    use \App\Models\Concerns\CatatAktivitas;

    public const KONDISI = [
        'baik'  => 'Baik',
        'rusak' => 'Rusak',
    ];

    protected $fillable = [
        'cabang_id',
        'kode_aset',
        'kategori',
        'nama',
        'spesifikasi',
        'tahun_pembelian',
        'harga',
        'kondisi',
        'jumlah',
        'keterangan',
    ];

    protected $casts = [
        'harga'           => 'integer',
        'jumlah'          => 'integer',
        'total_harga'     => 'integer',
        'tahun_pembelian' => 'integer',
    ];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    public function getLabelKondisiAttribute(): string
    {
        return self::KONDISI[$this->kondisi] ?? $this->kondisi;
    }

    public function labelAktivitas(): string
    {
        return "{$this->kode_aset} {$this->nama} ({$this->jumlah} unit, {$this->label_kondisi})";
    }

    /**
     * Kode berikutnya untuk cabang & tahun: AST-CJR001-2026-0001.
     * Dipakai bila kode tidak diisi manual.
     */
    public static function kodeBerikutnya(?Cabang $cabang, ?int $tahun = null): string
    {
        $tahun ??= (int) now()->year;
        $awalan = 'AST-' . ($cabang?->kode_cabang ?? 'PUSAT') . "-{$tahun}-";

        $terakhir = static::where('kode_aset', 'like', $awalan . '%')
            ->orderByDesc('kode_aset')
            ->value('kode_aset');

        $nomor = $terakhir ? ((int) substr($terakhir, strlen($awalan))) + 1 : 1;

        return $awalan . str_pad((string) $nomor, 4, '0', STR_PAD_LEFT);
    }
}
