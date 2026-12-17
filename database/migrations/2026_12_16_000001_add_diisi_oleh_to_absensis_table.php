<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Siapa yang terakhir mengisi absensi peserta ini (penting saat beberapa instruktur mengajar bersama)
        Schema::table('absensis', function (Blueprint $table) {
            $table->foreignId('diisi_oleh')->nullable()->after('keterangan')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diisi_oleh');
        });
    }
};
