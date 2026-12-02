<?php

namespace App\Filament\App\Resources\Users\Pages;

use App\Filament\App\Resources\Users\UserResource;
use App\Models\User;
use App\Services\ResourceNotificationService;
use App\Services\TenantRoleService;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription('The member is removed from this tenant. The account is deleted when no other tenant remains.')
                ->using(function (User $record, TenantRoleService $tenantRoleService, ResourceNotificationService $notifications): bool {
                    $tenant = Filament::getTenant();

                    $tenantRoleService->removeMember($record, $tenant);
                    $notifications->notifyMember($record, $tenant, ResourceNotificationService::REMOVED, auth()->user());

                    return true;
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['role'] = app(TenantRoleService::class)->roleFor($this->getRecord(), Filament::getTenant());

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $roleService = app(TenantRoleService::class);
            $previousRole = $roleService->roleFor($record, Filament::getTenant());

            $record->update(collect($data)->except('role')->all());
            $roleService->syncRole($record, Filament::getTenant(), $data['role']);

            if ($record->wasChanged() || $previousRole !== $data['role']) {
                app(ResourceNotificationService::class)->notifyMember($record, Filament::getTenant(), ResourceNotificationService::UPDATED, auth()->user());
            }

            return $record;
        });
    }
}
