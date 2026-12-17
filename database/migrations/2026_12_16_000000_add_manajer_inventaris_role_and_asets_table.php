<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ROLE_LAMA = "'superadmin','admin','admin_cabang','admin_sekolah','instruktur','bendahara','sekretaris'";

    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM(" . self::ROLE_LAMA . ",'manajer_inventaris') DEFAULT 'instruktur'");

        Schema::create('asets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabang_id')->nullable()->constrained()->nullOnDelete();

            $table->string('kode_aset', 50)->unique();
            $table->string('kategori', 100)->index();
            $table->string('nama');
            $table->text('spesifikasi')->nullable();
            $table->unsignedSmallInteger('tahun_pembelian')->nullable();
            $table->unsignedBigInteger('harga')->default(0);          // rupiah per unit
            $table->enum('kondisi', ['baik', 'rusak'])->default('baik');
            $table->unsignedInteger('jumlah')->default(1);
            // selalu harga × jumlah; dihitung database supaya tidak pernah tidak sinkron
            $table->unsignedBigInteger('total_harga')->storedAs('harga * jumlah');
            $table->string('keterangan', 500)->nullable();

            $table->timestamps();

            $table->index(['cabang_id', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asets');

        DB::table('users')->where('role', 'manajer_inventaris')->update(['role' => 'instruktur']);
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM(" . self::ROLE_LAMA . ") DEFAULT 'instruktur'");
    }
};
