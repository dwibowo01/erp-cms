<?php

namespace App\Filament\App\Resources\Clients\Schemas;

use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class ClientForm
{
    private static function withScheme(string $website): string
    {
        $website = trim($website);

        return str_contains($website, '://') ? $website : 'https://'.$website;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Client Information')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Company name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('code')
                            ->maxLength(20)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule) => $rule->withoutTrashed(),
                            ),
                        TextInput::make('tax_number')
                            ->label('Tax number (NPWP)')
                            ->maxLength(50),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make('Contact Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(50),
                        TextInput::make('website')
                            ->placeholder('www.example.com')
                            ->maxLength(255)
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (filled($value) && ! filter_var(self::withScheme($value), FILTER_VALIDATE_URL)) {
                                    $fail('Please enter a valid website, e.g. www.example.com.');
                                }
                            })
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? self::withScheme($state) : null)
                            ->columnSpanFull(),
                    ]),
                Section::make('Address')
                    ->columns(2)
                    ->schema([
                        Textarea::make('address')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('city')
                            ->maxLength(255),
                        TextInput::make('country')
                            ->maxLength(255),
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
