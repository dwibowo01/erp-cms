<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantRoleService;
use Illuminate\Database\Seeder;

class DeveloperSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(TenantRoleService $tenantRoleService): void
    {
        $user = User::updateOrCreate(
            ['email' => 'dev@caputra.com'],
            ['name' => 'Developer', 'password' => 'password'],
        );

        Tenant::query()->each(function (Tenant $tenant) use ($user, $tenantRoleService): void {
            $tenantRoleService->addMember($user, $tenant, 'Super Admin');
        });
    }
}
