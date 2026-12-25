<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Konten website publik (officialmyrobo.com). Tabel baru saja, tidak menyentuh data lama.
 * Kolom teks dua bahasa: <nama>_id (wajib di form) dan <nama>_en (opsional, jatuh ke _id).
 */
return new class extends Migration
{
    private const TABEL = [
        'situs_juara', 'situs_kompetisi_foto', 'situs_kompetisi', 'situs_angka', 'situs_keunggulan',
        'situs_kursus', 'situs_materi', 'situs_mitra', 'situs_lokasi', 'situs_testimoni', 'situs_faq',
        'situs_pengaturan',
    ];

    public function up(): void
    {
        Schema::create('situs_pengaturan', function (Blueprint $t) {
            $t->id();
            $t->string('kunci', 60)->unique();
            $t->text('nilai')->nullable();
            $t->timestamps();
        });

        $this->daftar('situs_angka', function (Blueprint $t) {
            $this->dwibahasa($t, 'label');
            $t->string('nilai', 20);
            $t->string('akhiran', 10)->nullable();
        });

        $this->daftar('situs_keunggulan', function (Blueprint $t) {
            $this->dwibahasa($t, 'judul');
            $this->dwibahasa($t, 'deskripsi', panjang: true);
            $t->string('gambar')->nullable();
        });

        $this->daftar('situs_kursus', function (Blueprint $t) {
            $t->string('slug', 80)->unique();
            $this->dwibahasa($t, 'nama');
            $t->string('usia', 40)->nullable();
            $this->dwibahasa($t, 'deskripsi', panjang: true);
            $this->dwibahasa($t, 'poin', panjang: true);   // satu poin materi per baris
            $t->string('gambar')->nullable();
        });

        $this->daftar('situs_materi', function (Blueprint $t) {
            $t->enum('jenis', ['belajar', 'metode'])->index();
            $this->dwibahasa($t, 'judul');
            $this->dwibahasa($t, 'deskripsi', panjang: true);
            $t->string('gambar')->nullable();
        });

        $this->daftar('situs_kompetisi', function (Blueprint $t) {
            $t->string('slug', 120)->unique();
            $this->dwibahasa($t, 'nama');
            $t->date('tanggal')->nullable();
            $t->string('lokasi')->nullable();
            $this->dwibahasa($t, 'deskripsi', panjang: true);
            $t->string('sampul')->nullable();
            $t->boolean('di_beranda')->default(false);
        });

        Schema::create('situs_kompetisi_foto', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kompetisi_id')->constrained('situs_kompetisi')->cascadeOnDelete();
            $t->string('path');
            $this->dwibahasa($t, 'keterangan');
            $t->unsignedInteger('urutan')->default(0);
            $t->timestamps();
        });

        Schema::create('situs_juara', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kompetisi_id')->constrained('situs_kompetisi')->cascadeOnDelete();
            $t->string('nama');
            $t->string('peringkat', 60)->nullable();
            $this->dwibahasa($t, 'kategori');
            $t->string('foto')->nullable();
            $t->unsignedInteger('urutan')->default(0);
            $t->timestamps();
        });

        $this->daftar('situs_mitra', function (Blueprint $t) {
            $t->string('nama');
            $t->string('logo')->nullable();
            $t->string('kota', 80)->nullable();
            $this->dwibahasa($t, 'program');
        });

        $this->daftar('situs_lokasi', function (Blueprint $t) {
            $t->string('nama');
            $t->string('alamat', 500)->nullable();
            $t->string('kota', 80)->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->string('maps_url', 500)->nullable();
            $this->dwibahasa($t, 'jam_buka');
        });

        $this->daftar('situs_testimoni', function (Blueprint $t) {
            $t->string('nama');
            $this->dwibahasa($t, 'peran');
            $this->dwibahasa($t, 'isi', panjang: true);
            $t->string('foto')->nullable();
        });

        $this->daftar('situs_faq', function (Blueprint $t) {
            $this->dwibahasa($t, 'pertanyaan', panjang: true);
            $this->dwibahasa($t, 'jawaban', panjang: true);
        });
    }

    public function down(): void
    {
        foreach (self::TABEL as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }

    /** Tabel daftar konten: kolom isi + urutan + tampil. */
    private function daftar(string $nama, \Closure $kolom): void
    {
        Schema::create($nama, function (Blueprint $t) use ($kolom) {
            $t->id();
            $kolom($t);
            $t->unsignedInteger('urutan')->default(0);
            $t->boolean('tampil')->default(true);
            $t->timestamps();
            $t->index(['tampil', 'urutan']);
        });
    }

    private function dwibahasa(Blueprint $t, string $nama, bool $panjang = false): void
    {
        foreach (['id', 'en'] as $bahasa) {
            $panjang ? $t->text("{$nama}_{$bahasa}")->nullable() : $t->string("{$nama}_{$bahasa}")->nullable();
        }
    }
};
