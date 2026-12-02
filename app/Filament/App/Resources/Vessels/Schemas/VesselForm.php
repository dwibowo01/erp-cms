<?php

namespace App\Filament\App\Resources\Vessels\Schemas;

use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class VesselForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Vessel Information')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Vessel name')
                            ->required()
                            ->maxLength(255),
                        Select::make('client_id')
                            ->label('Owner / Client')
                            ->relationship(
                                name: 'client',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) => $query->where('tenant_id', Filament::getTenant()?->getKey())->where('is_active', true),
                            )
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('imo_number')
                            ->label('IMO number')
                            ->length(7)
                            ->numeric()
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule) => $rule->withoutTrashed(),
                            ),
                        TextInput::make('call_sign')
                            ->maxLength(20),
                        TextInput::make('type')
                            ->label('Vessel type')
                            ->datalist(['Tug Boat', 'Barge', 'Bulk Carrier', 'Tanker', 'Container Ship', 'General Cargo', 'Passenger Ship', 'Offshore Support Vessel'])
                            ->maxLength(255),
                        TextInput::make('flag')
                            ->maxLength(255),
                        TextInput::make('classification_society')
                            ->datalist(['BKI', 'ABS', 'DNV', 'LR', 'BV', 'ClassNK', 'KR'])
                            ->maxLength(255),
                        TextInput::make('year_built')
                            ->numeric()
                            ->minValue(1800)
                            ->maxValue((int) now()->addYears(5)->format('Y')),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make('Principal Dimensions')
                    ->columns(3)
                    ->schema([
                        TextInput::make('length_overall')
                            ->label('LOA')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('m'),
                        TextInput::make('breadth')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('m'),
                        TextInput::make('depth')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('m'),
                        TextInput::make('draft')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('m'),
                        TextInput::make('gross_tonnage')
                            ->label('Gross tonnage')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('GT'),
                        TextInput::make('deadweight')
                            ->label('Deadweight')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('DWT'),
                    ]),
                Section::make('Notes')
                    ->collapsed()
                    ->schema([
                        Textarea::make('notes')
                            ->rows(4)
                            ->hiddenLabel(),
                    ]),
            ]);
    }
}
