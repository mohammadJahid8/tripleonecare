<?php

namespace App\Filament\Resources\Deals\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DealInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Deal')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('name'),
                            TextEntry::make('contact.name')->label('Contact'),
                            TextEntry::make('contact.company')->label('Company')->placeholder('—'),
                            TextEntry::make('owner.name')->label('Owner')->placeholder('Unassigned'),
                        ]),
                    ]),
                Section::make('Pipeline')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('pipeline.name'),
                            TextEntry::make('stage.name')->label('Stage')->badge(),
                            TextEntry::make('status')->badge(),
                            TextEntry::make('value')->money('NZD')->placeholder('—'),
                            TextEntry::make('expected_close_at')->date()->placeholder('—'),
                        ]),
                    ]),
                Section::make('Notes')
                    ->schema([
                        TextEntry::make('notes')->placeholder('—')->columnSpanFull(),
                    ])
                    ->collapsed(),
            ]);
    }
}
