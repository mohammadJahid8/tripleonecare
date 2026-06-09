<?php

namespace App\Filament\Resources\KitAudits\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class KitAuditInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Audit')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('kitInstance.kitType.name')->label('Kit type'),
                            TextEntry::make('kitInstance.customerLocation.name')->label('Location')->placeholder('—'),
                            TextEntry::make('audit_date')->date(),
                            TextEntry::make('next_audit_date')->date()->placeholder('—'),
                            TextEntry::make('auditor.name')->label('Auditor')->placeholder('—'),
                        ]),
                    ]),
                Section::make('Notes')
                    ->schema([
                        TextEntry::make('notes')->placeholder('—')->columnSpanFull(),
                    ]),
            ]);
    }
}
