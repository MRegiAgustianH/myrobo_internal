<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu template per (cabang, materi). NULL = berlaku untuk semua cabang / semua materi.
        // Urutan pakai: cabang+materi → cabang → materi (semua cabang) → bawaan → nilai bawaan di kode.
        Schema::create('rapor_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabang_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('materi_id')->nullable()->constrained()->cascadeOnDelete();

            $table->string('judul', 150);
            $table->string('subjudul', 150)->nullable();
            $table->char('warna', 7)->default('#d9d9d9');       // latar header tabel
            $table->string('logo_kanan')->nullable();          // path di disk public; kosong = logo aplikasi
            $table->boolean('tampilkan_logo_sekolah')->default(true);
            $table->boolean('tampilkan_watermark')->default(true);    // logo samar di latar halaman
            $table->boolean('tampilkan_predikat')->default(true);     // keterangan kategori predikat

            $table->string('nama_ekstrakurikuler', 100)->default('Robotik');
            // label format penilaian skor (format baru)
            $table->string('label_level', 50)->default('Level');
            $table->string('label_aspek_teknis', 100)->default('ASPEK TEKNIS (HARD SKILLS)');
            $table->string('label_aspek_karakter', 100)->default('ASPEK KARAKTER (SOFT SKILLS)');
            $table->string('label_hasil', 100)->default('HASIL AKHIR');
            // label format kompetensi (rapor lama)
            $table->string('label_materi', 100);
            $table->string('label_kemampuan', 100);
            $table->string('label_kesimpulan', 100);

            $table->string('kota', 100)->nullable();
            $table->string('jabatan_penandatangan', 100)->nullable();
            $table->string('nama_penandatangan', 100)->nullable();
            $table->string('ttd')->nullable();                 // gambar tanda tangan

            $table->enum('ukuran_kertas', ['F4', 'A4'])->default('A4');
            $table->string('catatan_kaki', 500)->nullable();

            $table->timestamps();

            // catatan: MySQL menganggap NULL selalu berbeda, jadi keunikan baris bawaan dijaga di kode (firstOrNew)
            $table->unique(['cabang_id', 'materi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapor_templates');
    }
};
