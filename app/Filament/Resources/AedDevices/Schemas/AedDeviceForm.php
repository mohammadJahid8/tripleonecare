<?php

namespace App\Filament\Resources\AedDevices\Schemas;

use App\Models\Contact;
use App\Models\CustomerLocation;
use App\Models\Region;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class AedDeviceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Device')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('manufacturer')
                                ->required()
                                ->maxLength(120)
                                ->columnSpan(1),
                            TextInput::make('model')
                                ->required()
                                ->maxLength(120)
                                ->columnSpan(1),
                            TextInput::make('serial')
                                ->required()
                                ->maxLength(120)
                                ->unique(ignoreRecord: true)
                                ->validationMessages(['unique' => 'An AED device with this serial number already exists.'])
                                ->columnSpan(1),
                            TextInput::make('manufactured_year')
                                ->numeric()
                                ->minValue(1990)
                                ->maxValue((int) date('Y'))
                                ->columnSpan(1),
                            TextInput::make('tidy_sale_number')
                                ->label('Tidy sale #')
                                ->maxLength(64)
                                ->columnSpan(1),
                            DatePicker::make('purchase_date')
                                ->columnSpan(1),
                            Textarea::make('notes')
                                ->rows(3)
                                ->columnSpanFull(),
                        ]),
                    ]),

                Section::make('Location')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('contact_id')
                                ->label('Customer')
                                ->options(fn () => Contact::query()
                                    ->orderBy('name')
                                    ->pluck('name', 'id'))
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                ->dehydrated(false)
                                ->afterStateUpdated(fn (Set $set) => $set('customer_location_id', null))
                                ->helperText('Pick a customer to load their locations.')
                                ->columnSpan(1),

                            Select::make('customer_location_id')
                                ->label('Customer location')
                                ->options(function (Get $get): array {
                                    $contactId = $get('contact_id');

                                    if (! $contactId) {
                                        return [];
                                    }

                                    return CustomerLocation::query()
                                        ->where('contact_id', $contactId)
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                        ->all();
                                })
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                ->afterStateUpdated(function (Set $set, $state): void {
                                    if (! $state) {
                                        return;
                                    }
                                    $location = CustomerLocation::query()->find($state);
                                    if ($location?->region_id) {
                                        $set('region_id', $location->region_id);
                                    }
                                })
                                ->helperText('Add new locations via Contacts > Locations.')
                                ->columnSpan(1),

                            Select::make('region_id')
                                ->label('Region')
                                ->options(fn () => Region::query()->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->helperText('Auto-populated from location, but can be overridden.')
                                ->columnSpanFull(),
                        ]),
                    ]),
            ]);
    }
}
