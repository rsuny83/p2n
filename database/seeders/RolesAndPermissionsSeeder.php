<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private const array AdminPermissions = [
        'review profiles',
        'moderate photos',
        'manage members',
        'verify members',
        'manage reports',
        'manage payments',
        'manage membership plan',
        'manage content',
        'suggest matches',
        'manage mosque partners',
    ];

    /**
     * Create the roles and permissions. Safe to run more than once.
     */
    public function run(): void
    {
        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->forgetCachedPermissions();

        foreach (self::AdminPermissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Site-wide settings are for the super admin only, who passes every check.
        Permission::findOrCreate('manage settings', 'web');

        $permissionRegistrar->forgetCachedPermissions();

        Role::findOrCreate('super-admin', 'web');
        Role::findOrCreate('member', 'web');
        Role::findOrCreate('admin', 'web')->givePermissionTo(self::AdminPermissions);

        $permissionRegistrar->forgetCachedPermissions();
    }
}
