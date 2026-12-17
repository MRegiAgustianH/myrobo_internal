<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Format rapor baru: skor 0–100 per komponen penilaian, dikelompokkan dalam
 * Aspek Teknis (hard skills) dan Aspek Karakter (soft skills). Satu daftar komponen
 * untuk semua materi. Rapor format lama (kompetensi + C/B/SB) tetap tersimpan apa adanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('komponen_penilaians', function (Blueprint $table) {
            $table->id();
            $table->enum('aspek', ['teknis', 'karakter']);
            $table->string('nama', 100);
            $table->string('keterangan', 255)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['aspek', 'aktif', 'urutan']);
        });

        // Komponen bawaan sesuai contoh format rapor baru
        $sekarang = now();
        $bawaan = [
            ['teknis', 'Mekanika & Perakitan', 'Kemampuan merakit komponen fisik robot dengan presisi, rapi dan kokoh.'],
            ['teknis', 'Troubleshooting', 'Kemampuan mendeteksi masalah atau error dan memperbaikinya secara mandiri.'],
            ['teknis', 'Inovasi Desain', 'Kreativitas dalam memodifikasi robot agar bekerja lebih efisien atau estetik.'],
            ['teknis', 'Pengoperasian Projek', 'Ketangkasan dalam menggunakan motor dan alat pendukung lainnya.'],
            ['karakter', 'Komunikasi', 'Kemampuan menyampaikan ide, bertanya, dan menjelaskan pekerjaan dengan jelas.'],
            ['karakter', 'Ketekunan (Resilience)', 'Sikap tidak menyerah saat menghadapi kegagalan pemrograman atau perakitan.'],
            ['karakter', 'Kedisiplinan', 'Kehadiran dan tanggung jawab terhadap alat-alat yang digunakan.'],
            ['karakter', 'Kemandirian', 'Inisiatif untuk mengeksplorasi materi baru di luar instruksi dasar.'],
        ];
        DB::table('komponen_penilaians')->insert(array_map(fn ($k, $i) => [
            'aspek' => $k[0], 'nama' => $k[1], 'keterangan' => $k[2], 'urutan' => ($i % 4) + 1,
            'aktif' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang,
        ], $bawaan, array_keys($bawaan)));

        // Skor per rapor. Nama, aspek & keterangan disalin, supaya rapor yang sudah jadi
        // tidak ikut berubah bila daftar komponen diedit belakangan.
        Schema::create('rapor_skors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('komponen_penilaian_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('aspek', ['teknis', 'karakter']);
            $table->string('nama', 100);
            $table->string('keterangan', 255)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->unsignedTinyInteger('skor');
            $table->timestamps();

            $table->unique(['rapor_id', 'komponen_penilaian_id']);
        });

        Schema::table('rapors', function (Blueprint $table) {
            // "skor" = format baru; "kompetensi" = format lama (C/B/SB per indikator)
            $table->string('format', 20)->default('skor')->after('semester_id');
            $table->decimal('nilai_angka', 5, 2)->nullable()->after('nilai_akhir');
        });

        // rapor yang sudah dinilai dengan cara lama tetap format lama; draf kosong langsung format baru
        DB::table('rapors')
            ->where(fn ($q) => $q->where('status', '!=', 'draft')
                ->orWhereExists(fn ($s) => $s->from('rapor_nilais')->whereColumn('rapor_nilais.rapor_id', 'rapors.id')))
            ->update(['format' => 'kompetensi']);
    }

    public function down(): void
    {
        Schema::table('rapors', function (Blueprint $table) {
            $table->dropColumn(['format', 'nilai_angka']);
        });
        Schema::dropIfExists('rapor_skors');
        Schema::dropIfExists('komponen_penilaians');
    }
};
