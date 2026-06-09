<?php

namespace App\Filament\Resources\KitInstances\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class KitInstanceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Kit')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('kitType.name')->label('Kit type'),
                            TextEntry::make('serial')->placeholder('—'),
                        ]),
                    ]),
                Section::make('Location')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('customerLocation.name')->label('Customer location')->placeholder('—'),
                            TextEntry::make('region.name')->label('Region')->placeholder('—'),
                        ]),
                    ]),
                Section::make('Notes')
                    ->schema([
                        TextEntry::make('notes')->placeholder('—')->columnSpanFull(),
                    ]),
            ]);
    }
}
