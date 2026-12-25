<?php

namespace App\Models\Concerns;

/**
 * Kolom teks dua bahasa disimpan sebagai <kolom>_id dan <kolom>_en.
 * Isian Inggris yang kosong ditampilkan dengan teks Indonesia, jadi halaman tidak pernah bolong.
 */
trait Dwibahasa
{
    public function teks(string $kolom, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $nilai = $this->getAttribute("{$kolom}_{$locale}");

        if ($locale !== 'id' && blank($nilai)) {
            $nilai = $this->getAttribute("{$kolom}_id");
        }

        return blank($nilai) ? null : $nilai;
    }
}
