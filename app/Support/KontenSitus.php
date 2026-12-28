<?php

namespace App\Support;

use App\Models\Situs\Pengaturan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;

/** Bantuan untuk website publik: link WhatsApp dan cache halaman. */
class KontenSitus
{
    /** Kunci cache data halaman publik; dihapus setiap konten disimpan. */
    public const CACHE_HALAMAN = ['situs.beranda', 'situs.kursus', 'situs.kompetisi', 'situs.program-sekolah', 'situs.tentang'];

    /** Kunci cache tanpa bahasa. */
    public const CACHE_LAIN = ['situs.footer-lokasi'];

    /** $pesan menggantikan pesan bawaan dari Pengaturan. */
    public static function waUrl(?string $locale = null, ?string $pesan = null): ?string
    {
        $digit = preg_replace('/\D+/', '', (string) Pengaturan::ambil('wa_nomor'));
        if ($digit === '') {
            return null;
        }

        // 08xx (format lokal) -> 628xx (format internasional yang dipakai wa.me)
        if (str_starts_with($digit, '0')) {
            $digit = '62' . substr($digit, 1);
        }

        $pesan ??= Pengaturan::teks('wa_pesan', $locale);

        return 'https://wa.me/' . $digit . ($pesan ? '?text=' . urlencode($pesan) : '');
    }

    /** URL banner website: unggahan dari Pengaturan, atau banner bawaan. 'buram' bawaan ada di site.css. */
    public static function banner(): array
    {
        $path = Pengaturan::ambil('banner');
        if ($path && Storage::disk('public')->exists($path)) {
            return array_map(fn ($p) => asset('storage/' . $p), GambarKonten::versiBanner($path)) + ['bawaan' => false];
        }

        return [
            'besar'  => Vite::asset('resources/images/situs/banner-1920.webp'),
            'kecil'  => Vite::asset('resources/images/situs/banner-960.webp'),
            'buram'  => null,
            'bawaan' => true,
        ];
    }

    public static function lupakanCache(): void
    {
        Cache::forget(Pengaturan::CACHE);
        foreach (self::CACHE_LAIN as $kunci) {
            Cache::forget($kunci);
        }
        foreach (self::CACHE_HALAMAN as $kunci) {
            foreach (['id', 'en'] as $bahasa) {
                Cache::forget("{$kunci}.{$bahasa}");
            }
        }
    }
}
