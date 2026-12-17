<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Cabang;
use App\Models\ModuleSetting;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Menyiapkan data lama (sebelum ada fitur cabang) agar siap dipakai sistem baru.
 * Aman dijalankan berulang kali: hanya mengisi yang masih kosong, tidak pernah
 * menimpa hak akses atau data yang sudah diatur, dan tidak pernah mengubah password.
 *
 *   php artisan myrobo:siapkan-produksi --dry-run
 *   php artisan myrobo:siapkan-produksi --superadmin=admin
 */
class SiapkanProduksi extends Command
{
    protected $signature = 'myrobo:siapkan-produksi
        {--cabang-kode=CJR001 : Kode cabang tempat semua data lama dimasukkan}
        {--cabang-nama=CIANJUR : Nama cabang bila cabang itu belum ada}
        {--superadmin= : Username yang dijadikan superadmin bila belum ada superadmin}
        {--dry-run : Hanya tampilkan apa yang akan berubah, tanpa menyimpan}';

    protected $description = 'Petakan data lama ke cabang, isi hak akses bawaan, dan pastikan ada superadmin';

    /** tabel => kolom yang menentukan cabang lewat sekolah (jika ada) */
    private const TABEL_CABANG = [
        'sekolahs'      => null,
        'jadwals'       => 'sekolah_id',
        'home_privates' => null,
        'keuangans'     => 'sekolah_id',
        'tarif_gajis'   => 'sekolah_id',
        'rapor_tugas'   => 'sekolah_id',
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $ringkasan = [];

        if ($dryRun) {
            $this->warn('MODE UJI (--dry-run): tidak ada yang disimpan.');
        }

        DB::beginTransaction();

        try {
            // 1. Cabang tujuan data lama
            $cabang = Cabang::firstWhere('kode_cabang', $this->option('cabang-kode'));
            if (! $cabang) {
                $cabang = Cabang::create([
                    'kode_cabang' => $this->option('cabang-kode'),
                    'nama_cabang' => $this->option('cabang-nama'),
                    'is_aktif'    => true,
                ]);
                $ringkasan[] = ['Cabang dibuat', "{$cabang->nama_cabang} ({$cabang->kode_cabang})"];
            } else {
                $ringkasan[] = ['Cabang tujuan', "{$cabang->nama_cabang} ({$cabang->kode_cabang}) sudah ada"];
            }

            // 2. Data tanpa cabang → ikut cabang sekolahnya, atau cabang tujuan
            foreach (self::TABEL_CABANG as $tabel => $kolomSekolah) {
                $jumlah = 0;

                if ($kolomSekolah) {
                    $jumlah += DB::table($tabel)
                        ->whereNull("{$tabel}.cabang_id")
                        ->whereNotNull("{$tabel}.{$kolomSekolah}")
                        ->join('sekolahs', 'sekolahs.id', '=', "{$tabel}.{$kolomSekolah}")
                        ->whereNotNull('sekolahs.cabang_id')
                        ->update(["{$tabel}.cabang_id" => DB::raw('sekolahs.cabang_id')]);
                }

                $jumlah += DB::table($tabel)->whereNull('cabang_id')->update(['cabang_id' => $cabang->id]);
                $ringkasan[] = ["{$tabel}: dipetakan ke cabang", $jumlah];
            }

            // User: superadmin memang tanpa cabang; admin_sekolah ikut sekolahnya
            $jumlahUser = DB::table('users')
                ->whereNull('users.cabang_id')->where('users.role', 'admin_sekolah')
                ->join('sekolahs', 'sekolahs.id', '=', 'users.sekolah_id')
                ->whereNotNull('sekolahs.cabang_id')
                ->update(['users.cabang_id' => DB::raw('sekolahs.cabang_id')]);
            $jumlahUser += DB::table('users')
                ->whereNull('cabang_id')->where('role', '!=', 'superadmin')
                ->update(['cabang_id' => $cabang->id]);
            $ringkasan[] = ['users: dipetakan ke cabang', $jumlahUser];

            // 3. Hak akses bawaan: hanya yang belum ada (pengaturan yang sudah diubah tidak ditimpa)
            $hakBaru = 0;
            foreach (array_keys(Permission::roles()) as $role) {
                foreach (array_keys(Permission::modules()) as $module) {
                    [$c, $r, $u, $d] = Permission::bawaan($role, $module);
                    $perm = Permission::firstOrCreate(
                        ['role' => $role, 'module' => $module],
                        ['can_create' => $c, 'can_read' => $r, 'can_update' => $u, 'can_delete' => $d],
                    );
                    $hakBaru += (int) $perm->wasRecentlyCreated;
                }
            }
            $ringkasan[] = ['Hak akses bawaan ditambahkan', $hakBaru];

            // 4. Semua modul aktif secara bawaan
            $modulBaru = 0;
            foreach (array_keys(ModuleSetting::modules()) as $module) {
                $modulBaru += (int) ModuleSetting::firstOrCreate(['module' => $module], ['is_active' => true])->wasRecentlyCreated;
            }
            $ringkasan[] = ['Pengaturan modul ditambahkan', $modulBaru];

            // 5. Superadmin
            if (User::where('role', 'superadmin')->exists()) {
                $ringkasan[] = ['Superadmin', User::where('role', 'superadmin')->pluck('username')->implode(', ')];
            } elseif ($username = $this->option('superadmin')) {
                $user = User::firstWhere('username', $username);
                if (! $user) {
                    throw new \RuntimeException("Username \"{$username}\" tidak ditemukan.");
                }
                $user->update(['role' => 'superadmin', 'cabang_id' => null]);
                $ringkasan[] = ['Superadmin', "{$username} dinaikkan menjadi superadmin"];
            } else {
                $ringkasan[] = ['Superadmin', 'BELUM ADA. Jalankan lagi dengan --superadmin=<username>'];
            }

            if ($dryRun) {
                DB::rollBack();
            } else {
                ActivityLog::catat('akses', 'diubah', 'Menjalankan persiapan data produksi (myrobo:siapkan-produksi)', perubahan: [
                    'ringkasan' => ['dari' => null, 'ke' => collect($ringkasan)->map(fn ($r) => "{$r[0]}: {$r[1]}")->implode('; ')],
                ]);
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Gagal, tidak ada yang disimpan: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Langkah', 'Hasil'], $ringkasan);
        $this->peringatan();

        $this->info($dryRun ? 'Selesai (uji coba, tidak ada yang disimpan).' : 'Selesai.');

        return self::SUCCESS;
    }

    /** Hal-hal yang perlu ditindaklanjuti manusia; tidak diubah otomatis. */
    private function peringatan(): void
    {
        $adminSekolahTanpaSekolah = User::where('role', 'admin_sekolah')->whereNull('sekolah_id')->pluck('username');
        if ($adminSekolahTanpaSekolah->isNotEmpty()) {
            $this->warn('Akun admin sekolah tanpa sekolah (tidak akan melihat data apa pun sampai sekolahnya diisi di menu User): '
                . $adminSekolahTanpaSekolah->implode(', '));
        }

        $adminLama = User::where('role', 'admin')->pluck('username');
        if ($adminLama->isNotEmpty()) {
            $this->line('Akun role "admin" (lama) tetap punya akses penuh ke semua cabang: ' . $adminLama->implode(', '));
        }
    }
}
