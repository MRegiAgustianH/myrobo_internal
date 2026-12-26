<?php

namespace App\Support;

use App\Models\Situs\Pengaturan;
use Illuminate\Support\Facades\Cache;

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
