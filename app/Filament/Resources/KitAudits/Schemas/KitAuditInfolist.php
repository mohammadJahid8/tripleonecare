<?php

namespace App\Filament\Resources\KitAudits\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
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
                        Grid::make(3)->schema([
                            TextEntry::make('kitInstance.kitType.name')->label('Kit type'),
                            TextEntry::make('kitInstance.customerLocation.name')->label('Location')->placeholder('—'),
                            TextEntry::make('auditor.name')->label('Auditor')->placeholder('—'),
                            TextEntry::make('audit_date')->date(),
                            TextEntry::make('audit_frequency_months')->label('Frequency')->suffix(' months')->placeholder('—'),
                            TextEntry::make('next_audit_date')->label('Next audit')->date()->placeholder('—'),
                            TextEntry::make('time_start')->label('Time start')->placeholder('—'),
                            TextEntry::make('time_finish')->label('Time finish')->placeholder('—'),
                        ]),
                    ]),
                Section::make('Items')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->schema([
                                Grid::make(4)->schema([
                                    TextEntry::make('item_name')->label('Item'),
                                    TextEntry::make('required_qty')->label('Required'),
                                    TextEntry::make('qty_found')->label('Order')->placeholder('—'),
                                    TextEntry::make('warehouse_qty')->label('Warehouse')->badge()
                                        ->color(fn ($state): string => (int) $state > 0 ? 'warning' : 'gray'),
                                ]),
                            ]),
                    ]),
                Section::make('Notes')
                    ->schema([
                        TextEntry::make('notes')->placeholder('—')->columnSpanFull(),
                    ]),
            ]);
    }
}
