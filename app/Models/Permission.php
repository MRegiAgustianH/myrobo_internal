<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    protected $fillable = [
        'role',
        'module',
        'can_create',
        'can_read',
        'can_update',
        'can_delete',
    ];

    protected $casts = [
        'can_create' => 'boolean',
        'can_read'   => 'boolean',
        'can_update' => 'boolean',
        'can_delete' => 'boolean',
    ];

    // ponytail: hardcode modules here, move to config if roles/modules grow
    public static function modules(): array
    {
        return [
            'sekolah'       => 'Sekolah',
            'cabang'        => 'Cabang',
            'users'         => 'Pengguna',
            'home-private'  => 'Home Private',
            'jadwal'        => 'Jadwal',
            'materi'        => 'Materi & Modul',
            'keuangan'      => 'Keuangan',
            'pembayaran'    => 'Pembayaran',
            'absensi'       => 'Absensi',
            'rapor-tugas'   => 'Tugas Rapor',
            'rapor'         => 'Rapor',
            'tarif-gaji'    => 'Tarif Gaji',
            'aset'          => 'Data Aset',
            'template-rapor' => 'Template Rapor',
            'konten-website' => 'Konten Website',
        ];
    }

    public static function roles(): array
    {
        return [
            'superadmin'    => 'Superadmin',
            'admin_cabang'  => 'Admin Cabang',
            'sekretaris'    => 'Sekretaris',
            'bendahara'     => 'Bendahara',
            'admin_sekolah' => 'Admin Sekolah',
            'instruktur'    => 'Instruktur',
            'academic_development' => 'Academic Development',
            'marketing'     => 'Marketing',
        ];
    }

    /**
     * Hak akses bawaan [create, read, update, delete] per role & modul.
     * Dipakai oleh PermissionSeeder (lokal) dan myrobo:siapkan-produksi (server).
     */
    public static function bawaan(string $role, string $module): array
    {
        // Konten website publik berlaku untuk seluruh MyRobo: hanya superadmin dan marketing.
        // Role lain bisa dibuka superadmin lewat menu Hak Akses.
        if ($module === 'konten-website') {
            return in_array($role, ['superadmin', 'marketing'], true)
                ? [true, true, true, true] : [false, false, false, false];
        }

        // Marketing tidak melihat data internal apa pun
        if ($role === 'marketing') {
            return [false, false, false, false];
        }

        // Data aset hanya untuk pengelola inventaris dan admin
        if ($module === 'aset' && ! in_array($role, ['superadmin', 'admin_cabang', 'academic_development'], true)) {
            return [false, false, false, false];
        }

        return match ($role) {
            'academic_development' => $module === 'aset' ? [true, true, true, true] : [false, false, false, false],
            'superadmin'   => [true, true, true, true],
            'admin_cabang' => [true, true, true, false],
            'sekretaris'   => match ($module) {
                'sekolah', 'jadwal', 'absensi', 'rapor-tugas', 'pembayaran', 'template-rapor' => [true, true, true, false],
                default => [false, true, false, false],
            },
            'bendahara' => match ($module) {
                'pembayaran', 'keuangan' => [true, true, true, false],
                default => [false, true, false, false],
            },
            'admin_sekolah' => match ($module) {
                'pembayaran', 'absensi', 'rapor' => [false, true, true, false],
                default => [false, true, false, false],
            },
            // instruktur mengisi absensi peserta setiap sesi: wajib bisa "create"
            'instruktur' => match ($module) {
                'absensi'         => [true, true, true, false],
                'jadwal', 'rapor' => [false, true, true, false],
                default           => [false, true, false, false],
            },
            default => [false, true, false, false],
        };
    }
}
