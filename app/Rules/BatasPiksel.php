<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Menolak gambar dengan jumlah piksel berlebihan sebelum didekode GD.
 * File 10 MB bisa berisi foto 48 megapiksel (±190 MB saat didekode) yang membuat PHP kehabisan memori di hosting.
 */
class BatasPiksel implements ValidationRule
{
    public const MEGAPIKSEL = 40;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $info = $value instanceof \Illuminate\Http\UploadedFile ? @getimagesize($value->getRealPath()) : false;
        if ($info && $info[0] * $info[1] > self::MEGAPIKSEL * 1_000_000) {
            $fail(':attribute terlalu besar (maksimal ' . self::MEGAPIKSEL . ' megapiksel). Perkecil fotonya dulu.');
        }
    }
}
