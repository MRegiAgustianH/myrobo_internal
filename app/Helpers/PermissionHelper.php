<?php

use App\Models\Permission;

if (!function_exists('user_can')) {
    function user_can(string $module, string $action): bool
    {
        $user = auth()->user();
        if (!$user) return false;

        // superadmin dan admin (role lama sebelum ada cabang) selalu punya akses penuh
        if (in_array($user->role, ['superadmin', 'admin'], true)) return true;

        // map action to column
        $column = match($action) {
            'create'  => 'can_create',
            'read'    => 'can_read',
            'update'  => 'can_update',
            'delete'  => 'can_delete',
            default   => null,
        };

        if (!$column) return true; // unknown action = allow (e.g. export, cetak)

        $perm = Permission::where('role', $user->role)
            ->where('module', $module)
            ->first();

        // Tidak ada baris hak akses = ditolak. Hak akses default diisi oleh
        // `php artisan myrobo:siapkan-produksi` (atau PermissionSeeder di lokal).
        return $perm ? (bool) $perm->$column : false;
    }
}
if (!function_exists('module_active')) {
    function module_active(string $module): bool
    {
        return \App\Models\ModuleSetting::isActive($module);
    }
}
