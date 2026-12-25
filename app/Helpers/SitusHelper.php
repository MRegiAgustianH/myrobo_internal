<?php

use Illuminate\Support\Facades\Route;

if (! function_exists('situs_route')) {
    /** URL halaman website publik dalam bahasa tertentu (default: bahasa aktif). Nama tanpa awalan "en.". */
    function situs_route(string $nama, mixed $param = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return route(($locale === 'en' ? 'en.' : '') . $nama, $param);
    }
}

if (! function_exists('situs_alternatif')) {
    /** URL halaman yang sedang dibuka dalam bahasa lain (untuk pengalih bahasa & hreflang). */
    function situs_alternatif(string $locale): string
    {
        $rute = Route::current();
        $nama = $rute?->getName();
        if (! $nama || ! str_contains($nama, 'situs.')) {
            return url($locale === 'en' ? '/en' : '/');
        }

        return situs_route(preg_replace('/^en\./', '', $nama), $rute->parameters(), $locale);
    }
}
