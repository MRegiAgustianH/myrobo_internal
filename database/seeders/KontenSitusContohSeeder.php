<?php

namespace Database\Seeders;

use App\Models\Situs\Angka;
use App\Models\Situs\Faq;
use App\Models\Situs\Keunggulan;
use App\Models\Situs\Kompetisi;
use App\Models\Situs\Kursus;
use App\Models\Situs\Lokasi;
use App\Models\Situs\Materi;
use App\Models\Situs\Mitra;
use App\Models\Situs\Pengaturan;
use App\Models\Situs\Testimoni;
use App\Support\KontenSitus;
use Illuminate\Database\Seeder;

/**
 * Konten CONTOH untuk pratinjau website di laptop. Semua teks diberi awalan [CONTOH]
 * supaya tidak pernah dikira konten asli. Konten asli diisi tim lewat panel Konten Website.
 *
 *   php artisan db:seed --class=KontenSitusContohSeeder   (lokal saja)
 */
class KontenSitusContohSeeder extends Seeder
{
    use TolakDiProduction;

    public function run(): void
    {
        $this->tolakDiProduction();

        Pengaturan::simpan([
            'wa_nomor'      => '081200000000',
            'wa_pesan_id'   => 'Halo MyRobo, saya ingin mencoba kelas gratis untuk anak saya.',
            'wa_pesan_en'   => 'Hello MyRobo, I would like to book a free trial class for my child.',
            'hero_judul_id' => '[CONTOH] Anak merakit, memprogram, dan berani mencoba',
            'hero_judul_en' => '[SAMPLE] Kids build, code, and dare to try',
            'hero_sub_id'   => '[CONTOH] Kelas robotik untuk anak dari level dasar sampai kompetisi.',
            'hero_sub_en'   => '[SAMPLE] Robotics classes for kids, from first build to competition.',
            'instagram'     => 'https://www.instagram.com/myrobo_official',
            'alamat'        => '[CONTOH] Alamat kantor MyRobo',
        ]);

        foreach ([['Siswa aktif', 'Active students'], ['Sekolah mitra', 'Partner schools'], ['Juara kompetisi', 'Competition winners']] as $i => [$id, $en]) {
            Angka::create(['label_id' => "[CONTOH] $id", 'label_en' => "[SAMPLE] $en", 'nilai' => '0', 'akhiran' => '+', 'urutan' => $i]);
        }

        foreach (['Belajar sambil merakit', 'Instruktur mendampingi', 'Jalur sampai kompetisi', 'Kelas kecil'] as $i => $judul) {
            Keunggulan::create(['judul_id' => "[CONTOH] $judul", 'deskripsi_id' => '[CONTOH] Deskripsi singkat keunggulan ini.', 'urutan' => $i]);
        }

        foreach ([['Basic Novice', '5-7 tahun'], ['Novice', '7-9 tahun'], ['Advanced Beginner', '9-12 tahun'], ['Advanced', '12+ tahun']] as $i => [$nama, $usia]) {
            Kursus::create([
                'slug' => \Illuminate\Support\Str::slug($nama), 'nama_id' => $nama, 'nama_en' => $nama, 'usia' => $usia,
                'deskripsi_id' => '[CONTOH] Deskripsi level kursus.', 'poin_id' => "[CONTOH] Poin materi 1\n[CONTOH] Poin materi 2\n[CONTOH] Poin materi 3",
                'urutan' => $i,
            ]);
        }

        foreach (['Mekanika', 'Elektronika', 'Pemrograman', 'Kerja tim'] as $i => $judul) {
            Materi::create(['jenis' => 'belajar', 'judul_id' => "[CONTOH] $judul", 'deskripsi_id' => '[CONTOH] Deskripsi singkat.', 'urutan' => $i]);
        }
        foreach (['Rakit', 'Program', 'Uji dan perbaiki'] as $i => $judul) {
            Materi::create(['jenis' => 'metode', 'judul_id' => "[CONTOH] $judul", 'deskripsi_id' => '[CONTOH] Deskripsi singkat.', 'urutan' => $i]);
        }

        $k = Kompetisi::create(['slug' => 'contoh-kompetisi-2026', 'nama_id' => '[CONTOH] Kompetisi Robotik 2026', 'tanggal' => '2026-11-15',
            'lokasi' => '[CONTOH] Bandung', 'deskripsi_id' => '[CONTOH] Deskripsi kompetisi.', 'di_beranda' => true]);
        $k->juara()->create(['nama' => '[CONTOH] Nama Siswa', 'peringkat' => 'Juara 1', 'kategori_id' => '[CONTOH] Kategori']);

        foreach (['Sekolah A', 'Sekolah B', 'Sekolah C'] as $i => $nama) {
            Mitra::create(['nama' => "[CONTOH] $nama", 'kota' => 'Cianjur', 'program_id' => 'Ekstrakurikuler', 'urutan' => $i]);
        }

        Lokasi::create(['nama' => '[CONTOH] MyRobo Cianjur', 'alamat' => '[CONTOH] Alamat lengkap', 'kota' => 'Cianjur',
            'lat' => -6.8168, 'lng' => 107.1425, 'jam_buka_id' => '[CONTOH] Senin-Sabtu 09.00-17.00']);

        Testimoni::create(['nama' => '[CONTOH] Nama orang tua', 'peran_id' => '[CONTOH] Orang tua siswa', 'isi_id' => '[CONTOH] Isi testimoni asli dari orang tua.']);

        Faq::create(['pertanyaan_id' => '[CONTOH] Mulai usia berapa anak bisa ikut?', 'jawaban_id' => '[CONTOH] Jawaban dari tim MyRobo.']);

        KontenSitus::lupakanCache();
    }
}
