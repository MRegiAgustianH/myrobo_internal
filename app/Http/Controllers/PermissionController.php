<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    public function index()
    {
        $modules = Permission::modules();
        $roles = Permission::roles();

        // Build permission matrix: [role][module] = permission
        $perms = Permission::all()->keyBy(fn($p) => $p->role . '.' . $p->module);
        $moduleSettings = \App\Models\ModuleSetting::all()->keyBy('module');

        return view('admin.permissions.index', compact('modules', 'roles', 'perms', 'moduleSettings'));
    }

    public function update(Request $request)
    {
        // 'lengkap' adalah isian terakhir di form. Tanpa penanda ini kiriman yang kosong atau terpotong
        // terbaca sebagai "semua centang dilepas" dan menghapus izin semua role.
        $request->validate(
            ['lengkap' => 'required', 'izin' => 'nullable|array'],
            ['lengkap.required' => 'Hak akses tidak disimpan karena data form tidak lengkap. Muat ulang halaman lalu coba lagi.'],
        );

        $modules = array_keys(Permission::modules());
        $roles = array_keys(Permission::roles());
        $perubahan = [];

        foreach ($roles as $role) {
            foreach ($modules as $module) {
                // superadmin selalu penuh; kotaknya terkunci sehingga tidak ikut terkirim
                $izin = fn (string $aksi) => $role === 'superadmin' || $request->boolean("izin.{$role}.{$module}.can_{$aksi}");
                $perm = Permission::updateOrCreate(
                    ['role' => $role, 'module' => $module],
                    [
                        'can_create' => $izin('create'),
                        'can_read'   => $izin('read'),
                        'can_update' => $izin('update'),
                        'can_delete' => $izin('delete'),
                    ]
                );

                foreach (array_keys($perm->getChanges()) as $kolom) {
                    if (str_starts_with($kolom, 'can_')) {
                        $perubahan["{$role}.{$module}.{$kolom}"] = [
                            'dari' => ! $perm->$kolom,
                            'ke'   => $perm->$kolom,
                        ];
                    }
                }
            }
        }

        if ($perubahan) {
            \App\Models\ActivityLog::catat(
                'akses',
                'diubah',
                'Mengubah hak akses role (' . count($perubahan) . ' izin)',
                perubahan: $perubahan,
            );
        }

        return back()->with('success', 'Pengaturan hak akses berhasil disimpan.');
    }
    public function toggleModule(Request $request)
    {
        $request->validate([
            'module'          => 'required|string',
            'is_active'       => 'boolean',
            'maintenance_message' => 'nullable|string|max:255',
        ]);

        \App\Models\ModuleSetting::updateOrCreate(
            ['module' => $request->module],
            [
                'is_active' => $request->boolean('is_active'),
                'maintenance_message' => $request->maintenance_message,
            ]
        );

        return back()->with('success', 'Status modul berhasil diperbarui.');
    }
}