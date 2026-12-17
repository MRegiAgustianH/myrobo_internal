<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (array_keys(Permission::roles()) as $role) {
            foreach (array_keys(Permission::modules()) as $module) {
                [$create, $read, $update, $delete] = Permission::bawaan($role, $module);

                Permission::updateOrCreate(
                    ['role' => $role, 'module' => $module],
                    [
                        'can_create' => $create,
                        'can_read'   => $read,
                        'can_update' => $update,
                        'can_delete' => $delete,
                    ]
                );
            }
        }
    }
}
