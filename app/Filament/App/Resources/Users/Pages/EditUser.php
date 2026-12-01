<?php

namespace App\Filament\App\Resources\Users\Pages;

use App\Filament\App\Resources\Users\UserResource;
use App\Models\User;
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
                ->using(function (User $record, TenantRoleService $tenantRoleService): bool {
                    $tenantRoleService->removeMember($record, Filament::getTenant());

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
            $record->update(collect($data)->except('role')->all());

            app(TenantRoleService::class)->syncRole($record, Filament::getTenant(), $data['role']);

            return $record;
        });
    }
}
