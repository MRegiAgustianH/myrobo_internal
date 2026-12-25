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

        $data = $request->validate([
            // angka, spasi, tanda hubung, dan + di depan (mis. 0812-3456-7890 atau +62 812 3456 7890)
            'wa_nomor'         => ['nullable', 'regex:/^\+?[0-9][0-9\s\-]{7,18}$/'],
            'wa_pesan_id'      => $panjang, 'wa_pesan_en' => $panjang,
            'hero_judul_id'    => $teks, 'hero_judul_en' => $teks,
            'hero_sub_id'      => $panjang, 'hero_sub_en' => $panjang,
            'hero_cta_id'      => ['nullable', 'string', 'max:40'], 'hero_cta_en' => ['nullable', 'string', 'max:40'],
            'instagram'        => $url, 'tiktok' => $url, 'youtube' => $url, 'facebook' => $url,
            'email'            => ['nullable', 'email:filter', 'not_regex:/[<>"\']/', 'max:255'],
            'alamat'           => $panjang,
            'seo_judul_id'     => ['nullable', 'string', 'max:70'], 'seo_judul_en' => ['nullable', 'string', 'max:70'],
            'seo_deskripsi_id' => ['nullable', 'string', 'max:170'], 'seo_deskripsi_en' => ['nullable', 'string', 'max:170'],
            'og_gambar'        => ['nullable', ...GambarKonten::aturan()],
        ], ['wa_nomor.regex' => 'Nomor WhatsApp hanya boleh berisi angka, spasi, tanda hubung, dan + di depan.', 'email.not_regex' => 'Format email tidak valid.'] + GambarKonten::pesan('og_gambar'), [
            'wa_nomor' => 'Nomor WhatsApp', 'instagram' => 'Link Instagram', 'tiktok' => 'Link TikTok',
            'youtube' => 'Link YouTube', 'facebook' => 'Link Facebook', 'og_gambar' => 'Gambar pratinjau link',
        ]);

        unset($data['og_gambar']);
        if ($request->hasFile('og_gambar')) {
            GambarKonten::hapus(Pengaturan::ambil('og_gambar'));
            $data['og_gambar'] = GambarKonten::simpan($request->file('og_gambar'), 'situs/og', 1200);
        }

        // hanya kunci yang dikirim form yang diubah
        Pengaturan::simpan(array_intersect_key($data, array_flip(Pengaturan::KUNCI)));
        KontenSitus::lupakanCache();
        ActivityLog::catat('konten', 'mengubah', 'Mengubah pengaturan website');

        return redirect()->route('konten.pengaturan.edit')->with('success', 'Pengaturan website disimpan.');
    }
}
