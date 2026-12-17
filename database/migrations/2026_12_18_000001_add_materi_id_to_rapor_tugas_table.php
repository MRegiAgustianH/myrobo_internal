<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Materi ditetapkan per penugasan rapor (satu kelas = satu materi), bukan dipilih per anak.
        Schema::table('rapor_tugas', function (Blueprint $table) {
            $table->foreignId('materi_id')->nullable()->after('semester_id')->constrained()->nullOnDelete();
        });

        // Penugasan lama: isi materi bila semua rapornya memakai materi yang sama
        $seragam = DB::table('rapors')
            ->whereNotNull('materi_id')
            ->selectRaw('rapor_tugas_id, MIN(materi_id) as materi_id')
            ->groupBy('rapor_tugas_id')
            ->havingRaw('COUNT(DISTINCT materi_id) = 1')
            ->get();

        foreach ($seragam as $r) {
            DB::table('rapor_tugas')->where('id', $r->rapor_tugas_id)->whereNull('materi_id')->update(['materi_id' => $r->materi_id]);
        }
    }

    public function down(): void
    {
        Schema::table('rapor_tugas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('materi_id');
        });
    }
};
