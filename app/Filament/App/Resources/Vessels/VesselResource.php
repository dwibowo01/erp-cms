<?php

namespace App\Filament\App\Resources\Vessels;

use App\Filament\App\Concerns\ShowsNotificationBadge;
use App\Filament\App\Resources\Vessels\Pages\CreateVessel;
use App\Filament\App\Resources\Vessels\Pages\EditVessel;
use App\Filament\App\Resources\Vessels\Pages\ListVessels;
use App\Filament\App\Resources\Vessels\Schemas\VesselForm;
use App\Filament\App\Resources\Vessels\Tables\VesselsTable;
use App\Models\Vessel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class VesselResource extends Resource
{
    use ShowsNotificationBadge;

    protected static string $notificationKey = 'vessels';

    protected static ?string $model = Vessel::class;

    protected static string|UnitEnum|null $navigationGroup = 'Client Management';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'imo_number', 'call_sign'];
    }

    public static function form(Schema $schema): Schema
    {
        return VesselForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VesselsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVessels::route('/'),
            'create' => CreateVessel::route('/create'),
            'edit' => EditVessel::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
