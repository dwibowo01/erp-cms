<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

class TenantRoleService
{
    public function __construct(private PermissionRegistrar $permissionRegistrar) {}

    /**
     * Make the user a member of the tenant with the given role.
     */
    public function addMember(User $user, Tenant $tenant, string $role): void
    {
        $user->tenants()->syncWithoutDetaching([$tenant->getKey()]);

        $this->syncRole($user, $tenant, $role);
    }

    /**
     * Replace the user's role inside the given tenant only.
     */
    public function syncRole(User $user, Tenant $tenant, string $role): void
    {
        $this->inTenantContext($tenant, function () use ($user, $role): void {
            $user->unsetRelation('roles')->syncRoles([$role]);
        });
    }

    public function roleFor(User $user, Tenant $tenant): ?string
    {
        return $this->inTenantContext($tenant, function () use ($user): ?string {
            return $user->unsetRelation('roles')->getRoleNames()->first();
        });
    }

    /**
     * Remove the user from the tenant, and delete the account when no tenant is left.
     */
    public function removeMember(User $user, Tenant $tenant): void
    {
        $this->inTenantContext($tenant, function () use ($user): void {
            $user->unsetRelation('roles')->syncRoles([]);
        });

        $user->tenants()->detach($tenant->getKey());

        if (! $user->tenants()->exists()) {
            $user->delete();
        }
    }

    /**
     * Run the callback with the Spatie team set to the tenant, then restore the previous team.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    private function inTenantContext(Tenant $tenant, callable $callback): mixed
    {
        $previousTeamId = $this->permissionRegistrar->getPermissionsTeamId();
        $this->permissionRegistrar->setPermissionsTeamId($tenant->getKey());

        try {
            return $callback();
        } finally {
            $this->permissionRegistrar->setPermissionsTeamId($previousTeamId);
        }
    }
}
