<?php

namespace App\Filament\App\Resources\Users\Tables;

use App\Models\User;
use App\Services\TenantRoleService;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('The member is removed from this tenant. The account is deleted when no other tenant remains.')
                    ->using(function (User $record, TenantRoleService $tenantRoleService): bool {
                        $tenantRoleService->removeMember($record, Filament::getTenant());

                        return true;
                    }),
            ]);
    }
}
