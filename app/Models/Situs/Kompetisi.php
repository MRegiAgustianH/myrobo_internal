<?php

namespace App\Models\Situs;

use App\Models\Concerns\SlugOtomatis;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kompetisi extends KontenDaftar
{
    use SlugOtomatis;

    protected $table = 'situs_kompetisi';

    protected function casts(): array
    {
        return parent::casts() + ['tanggal' => 'date', 'di_beranda' => 'boolean'];
    }

    public function foto(): HasMany
    {
        return $this->hasMany(KompetisiFoto::class, 'kompetisi_id')->orderBy('urutan')->orderBy('id');
    }

    public function juara(): HasMany
    {
        return $this->hasMany(Juara::class, 'kompetisi_id')->orderBy('urutan')->orderBy('id');
    }
}
