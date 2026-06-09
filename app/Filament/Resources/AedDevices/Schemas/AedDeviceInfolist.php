<?php

namespace App\Filament\Resources\AedDevices\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AedDeviceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Device')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('serial'),
                            TextEntry::make('manufacturer'),
                            TextEntry::make('model'),
                            TextEntry::make('manufactured_year')->placeholder('—'),
                            TextEntry::make('tidy_sale_number')->label('Tidy sale #')->placeholder('—'),
                            TextEntry::make('purchase_date')->date()->placeholder('—'),
                            TextEntry::make('notes')->placeholder('—')->columnSpanFull(),
                        ]),
                    ]),
                Section::make('Location')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('customerLocation.name')->label('Customer location')->placeholder('—'),
                            TextEntry::make('region.name')->label('Region')->placeholder('—'),
                        ]),
                    ]),
            ]);
    }
}
