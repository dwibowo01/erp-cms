<?php

namespace App\Policies;

use App\Models\User;
use Filament\Facades\Filament;

/**
 * Members are managed by the Tenant Admin of the active tenant.
 * Super Admin is allowed everywhere through Gate::before.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('Tenant Admin');
    }

    public function view(User $user, User $model): bool
    {
        return $user->hasRole('Tenant Admin') && $this->belongsToActiveTenant($model);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Tenant Admin');
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasRole('Tenant Admin')
            && $this->belongsToActiveTenant($model)
            && ! $model->isSuperAdmin();
    }

    public function delete(User $user, User $model): bool
    {
        return $this->update($user, $model) && $user->isNot($model);
    }

    private function belongsToActiveTenant(User $model): bool
    {
        $tenant = Filament::getTenant();

        return $tenant !== null && $model->tenants()->whereKey($tenant->getKey())->exists();
    }
}
