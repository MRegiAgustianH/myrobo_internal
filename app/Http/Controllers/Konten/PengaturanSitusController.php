<?php

namespace App\Http\Controllers\Konten;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Situs\Pengaturan;
use App\Support\GambarKonten;
use App\Support\KontenSitus;
use Illuminate\Http\Request;

/** Nomor WhatsApp, teks hero, media sosial, dan SEO website. */
class PengaturanSitusController extends Controller
{
    public function edit()
    {
        return view('konten.pengaturan', ['p' => Pengaturan::semua()]);
    }

    public function update(Request $request)
    {
        $teks = ['nullable', 'string', 'max:255'];
        $panjang = ['nullable', 'string', 'max:1000'];
        $url = ['nullable', 'url', 'max:255'];

        $pendek = ['nullable', 'string', 'max:30'];

        $data = $request->validate([
            // angka, spasi, tanda hubung, dan + di depan (mis. 0812-3456-7890 atau +62 812 3456 7890)
            'wa_nomor'         => ['nullable', 'regex:/^\+?[0-9][0-9\s\-]{7,18}$/'],
            'wa_pesan_id'      => $panjang, 'wa_pesan_en' => $panjang,
            'hero_judul_id'    => $teks, 'hero_judul_en' => $teks,
            'hero_sub_id'      => $panjang, 'hero_sub_en' => $panjang,
            'hero_cta_id'      => $pendek, 'hero_cta_en' => $pendek,
            'hero_info_1_id'   => $pendek, 'hero_info_1_en' => $pendek, 'hero_info_2_id' => $pendek, 'hero_info_2_en' => $pendek,
            'hero_info_3_id'   => $pendek, 'hero_info_3_en' => $pendek, 'hero_info_4_id' => $pendek, 'hero_info_4_en' => $pendek,
            'hero_slogan_id'   => ['nullable', 'string', 'max:60'], 'hero_slogan_en' => ['nullable', 'string', 'max:60'],
            'tentang_id'       => ['nullable', 'string', 'max:300'], 'tentang_en' => ['nullable', 'string', 'max:300'],
            'penutup_judul_id' => ['nullable', 'string', 'max:80'], 'penutup_judul_en' => ['nullable', 'string', 'max:80'],
            'penutup_teks_id'  => ['nullable', 'string', 'max:300'], 'penutup_teks_en' => ['nullable', 'string', 'max:300'],
            'instagram'        => $url, 'tiktok' => $url, 'youtube' => $url, 'facebook' => $url,
            'email'            => ['nullable', 'email:filter', 'not_regex:/[<>"\']/', 'max:255'],
            'alamat'           => $panjang,
            'seo_judul_id'     => ['nullable', 'string', 'max:70'], 'seo_judul_en' => ['nullable', 'string', 'max:70'],
            'seo_deskripsi_id' => ['nullable', 'string', 'max:170'], 'seo_deskripsi_en' => ['nullable', 'string', 'max:170'],
            'og_gambar'        => ['nullable', ...GambarKonten::aturan()],
            'banner'           => ['nullable', 'bail', ...GambarKonten::aturan(), 'dimensions:min_width=1200,min_height=600'],
            'hapus_banner'     => ['nullable', 'boolean'],
        ], ['wa_nomor.regex' => 'Nomor WhatsApp hanya boleh berisi angka, spasi, tanda hubung, dan + di depan.', 'email.not_regex' => 'Format email tidak valid.',
            'max' => ':attribute maksimal :max huruf.', 'url' => ':attribute harus berupa link lengkap, diawali https://.', 'email' => 'Format email tidak valid.'] + GambarKonten::pesan('og_gambar') + GambarKonten::pesan('banner') + [
            'banner.dimensions' => ':attribute terlalu kecil. Ukurannya minimal 1200 × 600 piksel.',
        ], [
            'wa_nomor' => 'Nomor WhatsApp', 'instagram' => 'Link Instagram', 'tiktok' => 'Link TikTok',
            'youtube' => 'Link YouTube', 'facebook' => 'Link Facebook', 'og_gambar' => 'Gambar pratinjau link', 'banner' => 'Gambar banner',
        ] + $this->namaIsian());

        unset($data['og_gambar'], $data['banner'], $data['hapus_banner']);
        if ($request->hasFile('og_gambar')) {
            GambarKonten::hapus(Pengaturan::ambil('og_gambar'));
            $data['og_gambar'] = GambarKonten::simpan($request->file('og_gambar'), 'situs/og', 1200);
        }

        $bannerLama = Pengaturan::ambil('banner');
        if ($request->hasFile('banner')) {
            $data['banner'] = GambarKonten::simpanBanner($request->file('banner'));
        } elseif ($request->boolean('hapus_banner')) {
            $data['banner'] = null;
        }

        // hanya kunci yang dikirim form yang diubah
        Pengaturan::simpan(array_intersect_key($data, array_flip(Pengaturan::KUNCI)));
        if ($bannerLama && array_key_exists('banner', $data)) {
            array_map(GambarKonten::hapus(...), GambarKonten::versiBanner($bannerLama));
        }
        KontenSitus::lupakanCache();
        ActivityLog::catat('konten', 'mengubah', 'Mengubah pengaturan website');

        return redirect()->route('konten.pengaturan.edit')->with('success', 'Pengaturan website disimpan.');
    }

    /** Nama isian dua bahasa untuk pesan kesalahan. */
    private function namaIsian(): array
    {
        $nama = [
            'wa_pesan' => 'Pesan pembuka WhatsApp', 'hero_judul' => 'Judul utama', 'hero_sub' => 'Kalimat pendukung',
            'hero_cta' => 'Teks tombol coba kelas', 'hero_slogan' => 'Slogan', 'tentang' => 'Kalimat tentang MyRobo',
            'penutup_judul' => 'Judul ajakan penutup', 'penutup_teks' => 'Kalimat ajakan penutup',
            'seo_judul' => 'Judul Google', 'seo_deskripsi' => 'Deskripsi Google',
        ];
        foreach (array_keys(__('situs.hero.info', [], 'id')) as $i => $label) {
            $nama['hero_info_' . ($i + 1)] = "Info kecil \"{$label}\"";
        }

        return collect($nama)->flatMap(fn ($n, $k) => ["{$k}_id" => "{$n} (Indonesia)", "{$k}_en" => "{$n} (English)"])->all();
    }
}
