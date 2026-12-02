<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Staff roles and what they may do. Idempotent.
 */
class RolesSeeder extends Seeder
{
    public const PERMISSIONS = [
        'moderate listings',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        Role::findOrCreate(User::ROLE_SUPER_ADMIN, 'web')->syncPermissions(self::PERMISSIONS);
        Role::findOrCreate(User::ROLE_ADMIN, 'web')->syncPermissions(self::PERMISSIONS);
        Role::findOrCreate(User::ROLE_MODERATOR, 'web')->syncPermissions(['moderate listings']);
    }
}
