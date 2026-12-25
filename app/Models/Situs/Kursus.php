<?php

namespace App\Models\Situs;

use App\Models\Concerns\SlugOtomatis;

class Kursus extends KontenDaftar
{
    use SlugOtomatis;

    protected $table = 'situs_kursus';

    /** Poin materi: satu poin per baris di form. */
    public function daftarPoin(?string $locale = null): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->teks('poin', $locale)))));
    }
}
