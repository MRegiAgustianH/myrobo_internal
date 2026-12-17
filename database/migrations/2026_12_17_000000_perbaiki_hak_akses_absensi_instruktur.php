<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Seeder hak akses versi lama memberi instruktur absensi = create:0, padahal instruktur
 * mengisi absensi peserta setiap sesi. Akibatnya bagian "Absensi peserta" terkunci untuk
 * semua instruktur. Default sudah diperbaiki di Permission::bawaan(); migrasi ini
 * membetulkan database yang sudah terlanjur di-seed dengan nilai lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')
            ->where('role', 'instruktur')
            ->where('module', 'absensi')
            ->where('can_create', false)
            ->update(['can_create' => true, 'updated_at' => now()]);
    }

    public function down(): void
    {
        // tidak dikembalikan: nilai lama adalah bug
    }
};
