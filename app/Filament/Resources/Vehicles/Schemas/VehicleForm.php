<?php

namespace App\Filament\Resources\Vehicles\Schemas;

use App\Enums\VehicleStatus;
use App\Models\Region;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VehicleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Vehicle')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('registration')
                                ->required()
                                ->maxLength(16)
                                ->unique(ignoreRecord: true)
                                ->columnSpan(1),
                            Select::make('status')
                                ->options(VehicleStatus::class)
                                ->required()
                                ->default(VehicleStatus::Active->value)
                                ->columnSpan(1),
                            TextInput::make('make')
                                ->required()
                                ->maxLength(64)
                                ->columnSpan(1),
                            TextInput::make('model')
                                ->required()
                                ->maxLength(64)
                                ->columnSpan(1),
                            TextInput::make('year')
                                ->numeric()
                                ->minValue(1980)
                                ->maxValue((int) date('Y') + 1)
                                ->columnSpan(1),
                            TextInput::make('vin')
                                ->maxLength(32)
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Compliance & valuation')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('value')
                                ->label('Vehicle value')
                                ->numeric()
                                ->step(0.01)
                                ->prefix('$')
                                ->minValue(0)
                                ->columnSpan(1),
                            DatePicker::make('rego_expiry')
                                ->label('Rego expiry')
                                ->columnSpan(1),
                            DatePicker::make('wof_expiry')
                                ->label('WOF expiry')
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Assignment')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('assigned_to')
                                ->label('Assigned driver')
                                ->options(fn () => User::query()->where('is_active', true)->pluck('name', 'id'))
                                ->searchable()
                                ->columnSpan(1),
                            Select::make('region_id')
                                ->label('Region')
                                ->options(fn () => Region::query()->pluck('name', 'id'))
                                ->searchable()
                                ->columnSpan(1),
                        ]),
                        Textarea::make('notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
