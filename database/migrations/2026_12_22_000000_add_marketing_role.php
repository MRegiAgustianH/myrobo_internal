<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ROLE_LAMA = "'superadmin','admin','admin_cabang','admin_sekolah','instruktur','bendahara','sekretaris','manajer_inventaris'";

    public function up(): void
    {
        // Hanya menambah satu nilai enum; data pengguna yang ada tidak berubah.
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM(" . self::ROLE_LAMA . ",'marketing') DEFAULT 'instruktur'");
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'marketing')->update(['role' => 'instruktur']);
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM(" . self::ROLE_LAMA . ") DEFAULT 'instruktur'");
    }
};
