<?php

namespace App\Models\Situs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Pengaturan website (nomor WA, hero, media sosial, SEO) sebagai pasangan kunci-nilai. */
class Pengaturan extends Model
{
    public const CACHE = 'situs.pengaturan';

    public const KUNCI = [
        'wa_nomor', 'wa_pesan_id', 'wa_pesan_en',
        'hero_judul_id', 'hero_judul_en', 'hero_sub_id', 'hero_sub_en', 'hero_cta_id', 'hero_cta_en',
        'instagram', 'tiktok', 'youtube', 'facebook', 'email', 'alamat',
        'seo_judul_id', 'seo_judul_en', 'seo_deskripsi_id', 'seo_deskripsi_en', 'og_gambar',
    ];

    protected $table = 'situs_pengaturan';

    protected $guarded = ['id'];

    public static function semua(): array
    {
        return Cache::rememberForever(self::CACHE, fn () => static::pluck('nilai', 'kunci')->all());
    }

    public static function ambil(string $kunci, ?string $default = null): ?string
    {
        $nilai = static::semua()[$kunci] ?? null;

        return blank($nilai) ? $default : $nilai;
    }

    /** Teks dua bahasa: <kunci>_<locale>, jatuh ke <kunci>_id. */
    public static function teks(string $kunci, ?string $locale = null, ?string $default = null): ?string
    {
        $locale ??= app()->getLocale();

        return static::ambil("{$kunci}_{$locale}") ?? static::ambil("{$kunci}_id", $default);
    }

    public static function simpan(array $pasangan): void
    {
        foreach ($pasangan as $kunci => $nilai) {
            static::updateOrCreate(['kunci' => $kunci], ['nilai' => blank($nilai) ? null : trim((string) $nilai)]);
        }
        Cache::forget(self::CACHE);
    }
}
