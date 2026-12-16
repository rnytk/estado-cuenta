<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = config('access.permissions', []);

        foreach ($permissions as $permission) {
            Permission::query()->firstOrCreate([
                'name' => $permission['name'],
                'guard_name' => 'web',
            ]);
        }

        $defaultRoles = config('access.default_roles', []);

        foreach ($defaultRoles as $roleName => $rolePermissions) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            if ($role->wasRecentlyCreated) {
                $role->syncPermissions($rolePermissions);
            }
        }

        $hasActiveAdmin = User::query()
            ->where('is_active', true)
            ->role('administrador')
            ->exists();

        if (! $hasActiveAdmin) {
            $firstActiveUser = User::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->first();

            $firstActiveUser?->assignRole('administrador');
        }
    }
}
