<?php

namespace App\Filament\Resources\Equipment\Schemas;

use App\Enums\EquipmentStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EquipmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Equipment')
                    ->columns(2)
                    ->schema([
                        TextInput::make('serial_number')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(100),
                        TextInput::make('type')
                            ->required()
                            ->maxLength(100),
                        Select::make('status')
                            ->options(EquipmentStatus::class)
                            ->default(EquipmentStatus::Available)
                            ->required()
                            ->native(false),
                        Select::make('assigned_to')
                            ->label('Assigned to')
                            ->relationship('assignee', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('Unassigned'),
                        TextInput::make('cost')
                            ->label('Cost (NZD)')
                            ->numeric()
                            ->prefix('$')
                            ->step(0.01)
                            ->minValue(0),
                        TextInput::make('value')
                            ->label('Value (NZD)')
                            ->numeric()
                            ->prefix('$')
                            ->step(0.01)
                            ->minValue(0),
                        TextInput::make('location')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
