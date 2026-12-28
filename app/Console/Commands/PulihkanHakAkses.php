<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Permission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Mengembalikan hak akses yang terhapus massal, dari catatan "dari/ke" di log aktivitas.
 *
 *   php artisan myrobo:pulihkan-hak-akses --dry-run
 *   php artisan myrobo:pulihkan-hak-akses
 *   php artisan myrobo:pulihkan-hak-akses --bawaan   (bila lognya tidak ada)
 */
class PulihkanHakAkses extends Command
{
    protected $signature = 'myrobo:pulihkan-hak-akses
        {--bawaan : Kembalikan semua role ke hak akses bawaan, bukan dari log}
        {--dry-run : Hanya tampilkan apa yang akan berubah, tanpa menyimpan}';

    protected $description = 'Pulihkan hak akses role yang terhapus saat disimpan';

    private const KOLOM = ['can_create', 'can_read', 'can_update', 'can_delete'];

    /** Penghapusan sedikit izin dianggap pengaturan biasa, bukan kerusakan. */
    private const MINIMAL = 20;

    public function handle(): int
    {
        $target = $this->option('bawaan') ? $this->dariBawaan() : $this->dariLog();
        if ($target === null) {
            $this->error('Tidak ada log penghapusan hak akses massal. Untuk memakai hak akses bawaan, tambahkan --bawaan.');

            return self::FAILURE;
        }

        $jumlah = [];
        DB::transaction(function () use ($target, &$jumlah) {
            foreach ($target as $kunci => $nilai) {
                [$role, $module] = explode('.', $kunci);
                $perm = Permission::firstOrNew(['role' => $role, 'module' => $module]);
                $perm->fill($nilai);
                $berubah = count(array_intersect(array_keys($perm->getDirty()), self::KOLOM));
                $jumlah[$role] = ($jumlah[$role] ?? 0) + $berubah;
                if ($berubah && ! $this->option('dry-run')) {
                    $perm->save();
                }
            }
            if (array_sum($jumlah) && ! $this->option('dry-run')) {
                ActivityLog::catat('akses', 'diubah', 'Memulihkan hak akses role (' . array_sum($jumlah) . ' izin)');
            }
        });

        $nama = Permission::roles();
        $this->table(['Role', 'Izin yang diubah'], collect($jumlah)->map(fn ($n, $r) => [$nama[$r] ?? $r, $n])->values()->all());
        $this->info($this->option('dry-run') ? 'Uji coba, tidak ada yang disimpan.' : 'Hak akses sudah dipulihkan.');

        return self::SUCCESS;
    }

    /** Nilai sebelum penghapusan massal terakhir, atau null bila tidak ditemukan. */
    private function dariLog(): ?array
    {
        $log = ActivityLog::where('kategori', 'akses')->whereNotNull('perubahan')->latest('id')->cursor()->first(function ($log) {
            $izin = collect($log->perubahan)->filter(fn ($v, $k) => preg_match('/\.can_\w+$/', $k));

            return $izin->count() >= self::MINIMAL && $izin->every(fn ($v) => ($v['dari'] ?? null) === true && ($v['ke'] ?? null) === false);
        });
        if (! $log) {
            return null;
        }
        $this->line("Memakai log #{$log->id}, {$log->created_at->format('d-m-Y H:i')}, oleh {$log->user_name}.");

        $target = [];
        foreach ($log->perubahan as $kunci => $v) {
            [$role, $module, $kolom] = explode('.', $kunci);
            $role = $role === 'manajer_inventaris' ? 'academic_development' : $role; // nama role lama
            if (isset(Permission::roles()[$role], Permission::modules()[$module]) && in_array($kolom, self::KOLOM, true)) {
                $target["{$role}.{$module}"][$kolom] = true;
            }
        }

        return $target;
    }

    private function dariBawaan(): array
    {
        $target = [];
        foreach (array_keys(Permission::roles()) as $role) {
            foreach (array_keys(Permission::modules()) as $module) {
                $target["{$role}.{$module}"] = array_combine(self::KOLOM, Permission::bawaan($role, $module));
            }
        }

        return $target;
    }
}
