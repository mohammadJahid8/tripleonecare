<?php

namespace App\Filament\Resources\AedAudits\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AedAuditInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Audit')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('device.serial')->label('Device serial'),
                            TextEntry::make('auditor.name')->label('Auditor')->placeholder('—'),
                            TextEntry::make('audit_date')->date(),
                            TextEntry::make('next_audit_date')->date()->placeholder('—'),
                            TextEntry::make('joules_test_result')->label('Joules result')->placeholder('—'),
                        ]),
                    ]),
                Section::make('Notes')
                    ->schema([
                        TextEntry::make('notes')->placeholder('—')->columnSpanFull(),
                    ]),
            ]);
    }
}
