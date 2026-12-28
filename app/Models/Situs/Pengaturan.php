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
        'hero_info_1_id', 'hero_info_1_en', 'hero_info_2_id', 'hero_info_2_en',
        'hero_info_3_id', 'hero_info_3_en', 'hero_info_4_id', 'hero_info_4_en',
        'hero_slogan_id', 'hero_slogan_en', 'tentang_id', 'tentang_en',
        'penutup_judul_id', 'penutup_judul_en', 'penutup_teks_id', 'penutup_teks_en',
        'instagram', 'tiktok', 'youtube', 'facebook', 'email', 'alamat',
        'seo_judul_id', 'seo_judul_en', 'seo_deskripsi_id', 'seo_deskripsi_en', 'og_gambar', 'banner',
    ];

    /** Teks bawaan (lang/<bahasa>/situs.php) yang dipakai website selama isiannya kosong. */
    private const BAWAAN = [
        'hero_judul'    => 'hero.judul',
        'hero_sub'      => 'hero.sub',
        'hero_cta'      => 'cta.gratis',
        'hero_slogan'   => 'hero.slogan',
        'tentang'       => 'halaman.tentang_sub',
        'penutup_judul' => 'cta.judul',
        'penutup_teks'  => 'cta.teks',
        'seo_judul'     => 'seo.judul',
        'seo_deskripsi' => 'seo.deskripsi',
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

    public static function bawaan(string $kunci, ?string $locale = null): ?string
    {
        // hero_info_1 .. hero_info_4: urutan pasangan di hero.info
        if (preg_match('/^hero_info_(\d)$/', $kunci, $m)) {
            return array_values(__('situs.hero.info', [], $locale))[$m[1] - 1] ?? null;
        }

        return isset(self::BAWAAN[$kunci]) ? __('situs.' . self::BAWAAN[$kunci], [], $locale) : null;
    }

    /** Teks yang tampil di website: isian panel, atau teks bawaan bila kosong. */
    public static function tampil(string $kunci, ?string $locale = null): ?string
    {
        return static::teks($kunci, $locale, static::bawaan($kunci, $locale));
    }

    public static function simpan(array $pasangan): void
    {
        foreach ($pasangan as $kunci => $nilai) {
            static::updateOrCreate(['kunci' => $kunci], ['nilai' => blank($nilai) ? null : trim((string) $nilai)]);
        }
        Cache::forget(self::CACHE);
    }
}
