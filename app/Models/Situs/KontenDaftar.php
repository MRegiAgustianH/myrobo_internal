<?php

namespace App\Models\Situs;

use App\Models\Concerns\Dwibahasa;
use App\Models\Concerns\HapusCacheSitus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Dasar semua daftar konten website: bisa diurutkan dan disembunyikan. */
abstract class KontenDaftar extends Model
{
    use Dwibahasa, HapusCacheSitus;

    protected $guarded = ['id'];

    protected $attributes = ['urutan' => 0, 'tampil' => true];

    protected function casts(): array
    {
        return ['tampil' => 'boolean', 'urutan' => 'integer'];
    }

    public function scopeTampil(Builder $q): Builder
    {
        return $q->where('tampil', true)->orderBy('urutan')->orderBy('id');
    }
}
