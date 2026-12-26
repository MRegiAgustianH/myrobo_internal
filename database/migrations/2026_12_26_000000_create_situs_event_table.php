<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Event yang akan diadakan, tampil di beranda website publik. Tabel baru saja, tidak menyentuh data lama. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('situs_event', function (Blueprint $t) {
            $t->id();
            $t->string('nama_id')->nullable();
            $t->string('nama_en')->nullable();
            $t->date('tanggal_mulai');
            $t->date('tanggal_selesai')->nullable();
            $t->string('lokasi')->nullable();
            $t->text('deskripsi_id')->nullable();
            $t->text('deskripsi_en')->nullable();
            $t->string('poster')->nullable();
            $t->unsignedInteger('urutan')->default(0);
            $t->boolean('tampil')->default(true);
            $t->timestamps();
            $t->index(['tampil', 'tanggal_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('situs_event');
    }
};
