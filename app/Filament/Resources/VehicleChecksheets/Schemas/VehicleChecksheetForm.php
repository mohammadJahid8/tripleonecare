<?php

namespace App\Filament\Resources\VehicleChecksheets\Schemas;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleChecksheet;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VehicleChecksheetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()->schema([
                    Grid::make(2)->schema([
                        Select::make('vehicle_id')
                            ->label('Vehicle')
                            ->options(fn () => Vehicle::query()
                                ->orderBy('registration')
                                ->get()
                                ->mapWithKeys(fn (Vehicle $v) => [$v->id => "{$v->registration} — {$v->make} {$v->model}"]))
                            ->searchable()
                            ->required()
                            ->columnSpan(1),
                        Select::make('user_id')
                            ->label('Driver / submitter')
                            ->options(fn () => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                            ->default(fn () => auth()->id())
                            ->searchable()
                            ->required()
                            ->columnSpan(1),
                        DatePicker::make('checked_at')
                            ->label('Check date')
                            ->default(now())
                            ->required()
                            ->columnSpan(1),
                        TextInput::make('odometer_km')
                            ->label('Odometer (km)')
                            ->numeric()
                            ->minValue(0)
                            ->columnSpan(1),
                    ]),
                ]),

                Section::make('Checklist')
                    ->schema([
                        Repeater::make('items')
                            ->hiddenLabel()
                            ->default(VehicleChecksheet::defaultItems())
                            ->schema([
                                TextInput::make('label')
                                    ->disabled()
                                    ->dehydrated()
                                    ->columnSpan(7),
                                Checkbox::make('passed')
                                    ->label('OK')
                                    ->columnSpan(2),
                                TextInput::make('notes')
                                    ->columnSpan(3),
                            ])
                            ->columns(12)
                            ->addable()
                            ->deletable()
                            ->reorderable()
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->columnSpanFull(),
                    ]),

                Section::make('Photos & notes')
                    ->schema([
                        FileUpload::make('photos')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->disk('public')
                            ->directory('vehicle-checksheets')
                            ->visibility('public')
                            ->maxSize(10240)
                            ->maxFiles(10)
                            ->columnSpanFull(),
                        Textarea::make('notes')->rows(4)->columnSpanFull(),
                    ]),
            ]);
    }
}
