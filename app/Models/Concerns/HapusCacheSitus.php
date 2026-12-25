<?php

namespace App\Models\Concerns;

use App\Support\KontenSitus;

/** Setiap perubahan konten website menghapus cache halaman publik, dari jalur mana pun datangnya. */
trait HapusCacheSitus
{
    protected static function bootHapusCacheSitus(): void
    {
        static::saved(fn () => KontenSitus::lupakanCache());
        static::deleted(fn () => KontenSitus::lupakanCache());
    }
}
