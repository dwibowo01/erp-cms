<?php

namespace App\Filament\App\Resources\Users\Pages;

use App\Filament\App\Resources\Users\UserResource;
use App\Models\User;
use App\Services\ResourceNotificationService;
use App\Services\TenantRoleService;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create(collect($data)->except('role')->all());

            app(TenantRoleService::class)->addMember($user, Filament::getTenant(), $data['role']);
            app(ResourceNotificationService::class)->notifyMember($user, Filament::getTenant(), ResourceNotificationService::CREATED, auth()->user());

            return $user;
        });
    }
}
