<?php

namespace App\Models\Situs;

class Lokasi extends KontenDaftar
{
    protected $table = 'situs_lokasi';

    protected function casts(): array
    {
        return parent::casts() + ['lat' => 'float', 'lng' => 'float'];
    }

    public function punyaKoordinat(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }
}
