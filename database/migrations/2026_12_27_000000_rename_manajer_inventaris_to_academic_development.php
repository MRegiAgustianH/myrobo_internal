<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ROLE_TETAP = "'superadmin','admin','admin_cabang','admin_sekolah','instruktur','bendahara','sekretaris','marketing'";

    public function up(): void
    {
        $this->ganti('manajer_inventaris', 'academic_development');
    }

    public function down(): void
    {
        $this->ganti('academic_development', 'manajer_inventaris');
    }

    /** Akun, hak akses yang sudah diatur, dan catatan log ikut berpindah ke nama role yang baru. */
    private function ganti(string $lama, string $baru): void
    {
        // Kedua nilai diizinkan dulu supaya tidak ada akun yang kehilangan role di tengah jalan.
        $this->aturEnum("'{$lama}','{$baru}'");

        DB::table('users')->where('role', $lama)->update(['role' => $baru]);
        DB::table('activity_logs')->where('user_role', $lama)->update(['user_role' => $baru]);

        // unique(role, module): baris bawaan nama baru (bila sudah ada) kalah oleh pengaturan lama.
        $modul = DB::table('permissions')->where('role', $lama)->pluck('module');
        DB::table('permissions')->where('role', $baru)->whereIn('module', $modul)->delete();
        DB::table('permissions')->where('role', $lama)->update(['role' => $baru]);

        $this->aturEnum("'{$baru}'");
    }

    private function aturEnum(string $tambahan): void
    {
        DB::statement('ALTER TABLE users MODIFY COLUMN role ENUM(' . self::ROLE_TETAP . ",{$tambahan}) DEFAULT 'instruktur'");
    }
};
