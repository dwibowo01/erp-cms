<?php

namespace App\Filament\App\Resources\Users\Pages;

use App\Filament\App\Resources\Users\UserResource;
use App\Models\User;
use App\Services\ResourceNotificationService;
use App\Services\TenantRoleService;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Spatie\Permission\Models\Role;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->addExistingUserAction(),
            CreateAction::make(),
        ];
    }

    private function addExistingUserAction(): Action
    {
        return Action::make('addExistingUser')
            ->label('Add existing user')
            ->icon(Heroicon::OutlinedUserPlus)
            ->color('gray')
            ->visible(fn (): bool => auth()->user()->can('create', User::class))
            ->modalHeading('Add existing user to this tenant')
            ->modalDescription('Enter the email of a user who already has an account.')
            ->modalSubmitActionLabel('Add to tenant')
            ->schema([
                TextInput::make('email')
                    ->email()
                    ->required()
                    ->rules([
                        fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            $user = User::where('email', $value)->first();

                            if ($user === null || $user->isSuperAdmin()) {
                                $fail('No user with this email can be added.');

                                return;
                            }

                            if ($user->tenants()->whereKey(Filament::getTenant()->getKey())->exists()) {
                                $fail('This user is already a member of this tenant.');
                            }
                        },
                    ]),
                Select::make('role')
                    ->label('Role in this tenant')
                    ->options(fn (): array => Role::query()
                        ->where('name', '!=', 'Super Admin')
                        ->orderBy('id')
                        ->pluck('name', 'name')
                        ->all())
                    ->required()
                    ->native(false),
            ])
            ->action(function (array $data, TenantRoleService $tenantRoleService, ResourceNotificationService $notifications): void {
                $user = User::where('email', $data['email'])->firstOrFail();

                $tenantRoleService->addMember($user, Filament::getTenant(), $data['role']);
                $notifications->notifyMember($user, Filament::getTenant(), ResourceNotificationService::ADDED, auth()->user());

                Notification::make()
                    ->title("{$user->name} added to this tenant")
                    ->success()
                    ->send();
            });
    }
}
