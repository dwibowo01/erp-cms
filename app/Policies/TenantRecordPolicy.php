<?php

namespace App\Policies;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * Base policy for tenant-owned records: a permission check (`{resource}.{ability}`)
 * plus a guard that the record belongs to the active tenant.
 * Super Admin is allowed everywhere through Gate::before.
 */
abstract class TenantRecordPolicy
{
    /**
     * Permission prefix, e.g. "clients" for "clients.view".
     */
    abstract protected function resource(): string;

    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'view');
    }

    public function view(User $user, Model $record): bool
    {
        return $this->hasPermission($user, 'view') && $this->belongsToActiveTenant($record);
    }

    public function create(User $user): bool
    {
        return $this->hasPermission($user, 'create');
    }

    public function update(User $user, Model $record): bool
    {
        return $this->hasPermission($user, 'update') && $this->belongsToActiveTenant($record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->hasPermission($user, 'delete') && $this->belongsToActiveTenant($record);
    }

    public function deleteAny(User $user): bool
    {
        return $this->hasPermission($user, 'delete');
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->delete($user, $record);
    }

    public function restoreAny(User $user): bool
    {
        return $this->deleteAny($user);
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $this->delete($user, $record);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $this->deleteAny($user);
    }

    private function belongsToActiveTenant(Model $record): bool
    {
        $tenant = Filament::getTenant();

        return $tenant !== null && (int) $record->getAttribute('tenant_id') === (int) $tenant->getKey();
    }

    /**
     * A permission that has not been seeded yet denies access instead of throwing.
     */
    private function hasPermission(User $user, string $ability): bool
    {
        try {
            return $user->hasPermissionTo($this->resource().'.'.$ability);
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }
}
