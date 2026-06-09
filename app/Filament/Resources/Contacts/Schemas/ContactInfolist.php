<?php

namespace App\Filament\Resources\Contacts\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ContactInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Contact')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('name'),
                            TextEntry::make('company')->placeholder('—'),
                            TextEntry::make('email')->placeholder('—'),
                            TextEntry::make('phone')->placeholder('—'),
                        ]),
                    ]),
                Section::make('Ownership')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('source')->badge(),
                            TextEntry::make('owner.name')->label('Owner')->placeholder('Unassigned'),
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
