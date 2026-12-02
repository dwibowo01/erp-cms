<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Roles that may manage master data; every other role is read only.
     *
     * @var list<string>
     */
    public const MASTER_DATA_MANAGERS = ['Tenant Admin', 'Project Manager'];

    /**
     * @var list<string>
     */
    public const MASTER_DATA_RESOURCES = ['clients', 'vessels', 'contacts'];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            'Super Admin',
            'Tenant Admin',
            'Project Manager',
            'Supervisor',
            'KaDept',
            'Member',
        ];

        foreach ($roles as $role) {
            Role::findOrCreate($role, 'web');
        }

        $this->seedMasterDataPermissions();
    }

    private function seedMasterDataPermissions(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::MASTER_DATA_RESOURCES as $resource) {
            foreach (['view', 'create', 'update', 'delete'] as $ability) {
                Permission::findOrCreate("{$resource}.{$ability}", 'web');
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Role::query()->where('name', '!=', 'Super Admin')->get() as $role) {
            $abilities = in_array($role->name, self::MASTER_DATA_MANAGERS, true)
                ? ['view', 'create', 'update', 'delete']
                : ['view'];

            $role->givePermissionTo(
                collect(self::MASTER_DATA_RESOURCES)
                    ->flatMap(fn (string $resource): array => array_map(fn (string $ability): string => "{$resource}.{$ability}", $abilities))
                    ->all()
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
