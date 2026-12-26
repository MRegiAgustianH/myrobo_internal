<?php

namespace App\Support;

use App\Models\Situs;

/**
 * Definisi daftar konten website yang dikelola dengan satu halaman tabel + form yang sama.
 * Kompetisi (punya galeri & juara) dan Pengaturan punya halaman sendiri.
 *
 * Tipe kolom:
 *  - dwibahasa / dwibahasa_panjang : dua isian <kolom>_id (wajib bila 'wajib') dan <kolom>_en (opsional)
 *  - teks / teks_panjang / url / desimal : satu isian
 *  - tanggal : isian tanggal; 'sejak' = kolom yang tanggalnya tidak boleh didahului
 *  - gambar : unggahan, diperkecil otomatis; 'foto' => true menyimpan PNG sebagai WebP
 *
 * 'urut_otomatis' : urutan tampil ditentukan data (mis. tanggal), jadi tombol naik/turun tidak ditampilkan.
 */
class JenisKonten
{
    public static function semua(): array
    {
        return [
            'event' => [
                'model' => Situs\Event::class, 'judul' => 'Event', 'satuan' => 'event', 'urut_otomatis' => true,
                'bantuan' => 'Event yang akan diadakan. Yang terdekat tampil paling besar di beranda, dan hilang otomatis setelah tanggalnya lewat.',
                'kolom' => [
                    'nama'            => ['tipe' => 'dwibahasa', 'label' => 'Nama event', 'wajib' => true],
                    'tanggal_mulai'   => ['tipe' => 'tanggal', 'label' => 'Tanggal mulai', 'wajib' => true],
                    'tanggal_selesai' => ['tipe' => 'tanggal', 'label' => 'Tanggal selesai', 'sejak' => 'tanggal_mulai', 'bantuan' => 'Kosongkan bila hanya satu hari.'],
                    'lokasi'          => ['tipe' => 'teks', 'label' => 'Lokasi'],
                    'deskripsi'       => ['tipe' => 'dwibahasa_panjang', 'label' => 'Keterangan singkat'],
                    'poster'          => ['tipe' => 'gambar', 'label' => 'Poster', 'lebar' => 1200, 'foto' => true],
                ],
            ],
            'keunggulan' => [
                'model' => Situs\Keunggulan::class, 'judul' => 'Kenapa Pilih Kami', 'satuan' => 'keunggulan',
                'kolom' => [
                    'judul'     => ['tipe' => 'dwibahasa', 'label' => 'Judul', 'wajib' => true],
                    'deskripsi' => ['tipe' => 'dwibahasa_panjang', 'label' => 'Deskripsi'],
                    'gambar'    => ['tipe' => 'gambar', 'label' => 'Foto kegiatan'],
                ],
            ],
            'kursus' => [
                'model' => Situs\Kursus::class, 'judul' => 'Kursus', 'satuan' => 'kursus',
                'kolom' => [
                    'nama'      => ['tipe' => 'dwibahasa', 'label' => 'Nama level', 'wajib' => true, 'contoh' => 'Basic Novice'],
                    'usia'      => ['tipe' => 'teks', 'label' => 'Usia', 'maks' => 40, 'contoh' => '5-7 tahun'],
                    'deskripsi' => ['tipe' => 'dwibahasa_panjang', 'label' => 'Deskripsi', 'wajib' => true],
                    'poin'      => ['tipe' => 'dwibahasa_panjang', 'label' => 'Poin materi', 'bantuan' => 'Satu poin per baris.'],
                    'gambar'    => ['tipe' => 'gambar', 'label' => 'Gambar'],
                ],
            ],
            'belajar' => [
                'model' => Situs\Materi::class, 'filter' => ['jenis' => 'belajar'], 'judul' => 'Belajar Apa Saja', 'satuan' => 'materi',
                'kolom' => [
                    'judul'     => ['tipe' => 'dwibahasa', 'label' => 'Judul', 'wajib' => true],
                    'deskripsi' => ['tipe' => 'dwibahasa_panjang', 'label' => 'Deskripsi'],
                    'gambar'    => ['tipe' => 'gambar', 'label' => 'Gambar'],
                ],
            ],
            'metode' => [
                'model' => Situs\Materi::class, 'filter' => ['jenis' => 'metode'], 'judul' => 'Metode Pembelajaran', 'satuan' => 'metode',
                'bantuan' => 'Urutan di sini adalah urutan langkah yang tampil di website.',
                'kolom' => [
                    'judul'     => ['tipe' => 'dwibahasa', 'label' => 'Judul langkah', 'wajib' => true],
                    'deskripsi' => ['tipe' => 'dwibahasa_panjang', 'label' => 'Deskripsi'],
                    'gambar'    => ['tipe' => 'gambar', 'label' => 'Gambar'],
                ],
            ],
            'mitra' => [
                'model' => Situs\Mitra::class, 'judul' => 'Sekolah Mitra', 'satuan' => 'sekolah mitra',
                'kolom' => [
                    'nama'    => ['tipe' => 'teks', 'label' => 'Nama sekolah', 'wajib' => true],
                    'logo'    => ['tipe' => 'gambar', 'label' => 'Logo', 'lebar' => 800],
                    'kota'    => ['tipe' => 'teks', 'label' => 'Kota', 'maks' => 80],
                    'program' => ['tipe' => 'dwibahasa', 'label' => 'Program', 'contoh' => 'Ekstrakurikuler robotik'],
                ],
            ],
            'lokasi' => [
                'model' => Situs\Lokasi::class, 'judul' => 'Lokasi', 'satuan' => 'lokasi',
                'bantuan' => 'Koordinat bisa disalin dari Google Maps (klik kanan pada titik lokasi). Lokasi tanpa koordinat tetap tampil di daftar, tanpa titik di peta.',
                'kolom' => [
                    'nama'     => ['tipe' => 'teks', 'label' => 'Nama lokasi', 'wajib' => true],
                    'alamat'   => ['tipe' => 'teks_panjang', 'label' => 'Alamat', 'maks' => 500],
                    'kota'     => ['tipe' => 'teks', 'label' => 'Kota', 'maks' => 80],
                    'lat'      => ['tipe' => 'desimal', 'label' => 'Latitude', 'min' => -90, 'max' => 90, 'contoh' => '-6.8168'],
                    'lng'      => ['tipe' => 'desimal', 'label' => 'Longitude', 'min' => -180, 'max' => 180, 'contoh' => '107.1425'],
                    'maps_url' => ['tipe' => 'url', 'label' => 'Link Google Maps'],
                    'jam_buka' => ['tipe' => 'dwibahasa', 'label' => 'Jam buka', 'contoh' => 'Senin-Sabtu 09.00-17.00'],
                ],
            ],
            'testimoni' => [
                'model' => Situs\Testimoni::class, 'judul' => 'Testimoni', 'satuan' => 'testimoni',
                'bantuan' => 'Hanya testimoni asli dari orang tua atau sekolah, dengan izin mereka.',
                'kolom' => [
                    'nama'  => ['tipe' => 'teks', 'label' => 'Nama', 'wajib' => true],
                    'peran' => ['tipe' => 'dwibahasa', 'label' => 'Peran', 'contoh' => 'Orang tua siswa Novice'],
                    'isi'   => ['tipe' => 'dwibahasa_panjang', 'label' => 'Isi testimoni', 'wajib' => true],
                    'foto'  => ['tipe' => 'gambar', 'label' => 'Foto', 'lebar' => 600],
                ],
            ],
            'faq' => [
                'model' => Situs\Faq::class, 'judul' => 'FAQ', 'satuan' => 'pertanyaan',
                'bantuan' => 'Tulis pertanyaan yang benar-benar sering ditanyakan orang tua atau sekolah.',
                'kolom' => [
                    'pertanyaan' => ['tipe' => 'dwibahasa', 'label' => 'Pertanyaan', 'wajib' => true],
                    'jawaban'    => ['tipe' => 'dwibahasa_panjang', 'label' => 'Jawaban', 'wajib' => true],
                ],
            ],
        ];
    }

    public static function ambil(string $jenis): array
    {
        return self::semua()[$jenis] ?? abort(404);
    }

    /** Aturan validasi Laravel untuk satu jenis. */
    public static function aturan(array $def): array
    {
        $aturan = ['tampil' => ['nullable', 'boolean']];

        foreach ($def['kolom'] as $nama => $k) {
            $wajib = ($k['wajib'] ?? false) ? 'required' : 'nullable';
            $maks = $k['maks'] ?? (str_ends_with($k['tipe'], 'panjang') ? 5000 : 255);

            match ($k['tipe']) {
                'dwibahasa', 'dwibahasa_panjang' => $aturan += [
                    "{$nama}_id" => [$wajib, 'string', "max:$maks"],
                    "{$nama}_en" => ['nullable', 'string', "max:$maks"],
                ],
                'gambar'  => $aturan[$nama] = ['nullable', ...GambarKonten::aturan()],
                'url'     => $aturan[$nama] = [$wajib, 'url', 'max:500'],
                'tanggal' => $aturan[$nama] = [$wajib, 'date_format:Y-m-d', ...(isset($k['sejak']) ? ["after_or_equal:{$k['sejak']}"] : [])],
                'desimal' => $aturan[$nama] = [$wajib, 'numeric', 'between:' . $k['min'] . ',' . $k['max']],
                default   => $aturan[$nama] = [$wajib, 'string', "max:$maks"],
            };
        }

        return $aturan;
    }

    /** Nama kolom gambar pada satu jenis. */
    public static function kolomGambar(array $def): array
    {
        return array_keys(array_filter($def['kolom'], fn ($k) => $k['tipe'] === 'gambar'));
    }

    /** Kolom pertama yang dipakai sebagai judul baris di tabel. */
    public static function kolomJudul(array $def): string
    {
        $nama = array_key_first($def['kolom']);

        return str_starts_with($def['kolom'][$nama]['tipe'], 'dwibahasa') ? "{$nama}_id" : $nama;
    }
}
