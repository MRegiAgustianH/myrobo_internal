<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // Pelaku. Nama & role disalin supaya log tetap terbaca walau user dihapus.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('user_role', 30)->nullable();
            $table->foreignId('cabang_id')->nullable()->constrained()->nullOnDelete();

            // auth | absensi | pembayaran | keuangan | jadwal | rapor | data | akses | ekspor
            $table->string('kategori', 30);
            // login, logout, login_gagal, dikunci, dibuat, diubah, dihapus, mengunduh, ...
            $table->string('aksi', 30);
            $table->string('deskripsi', 500);

            // Data yang disentuh
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('perubahan')->nullable(); // {"kolom": {"dari": x, "ke": y}}

            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['kategori', 'created_at']);
            $table->index(['cabang_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
