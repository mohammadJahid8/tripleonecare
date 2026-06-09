<?php

namespace App\Filament\Resources\KitInstances\RelationManagers;

use App\Models\KitAudit;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KitAuditsRelationManager extends RelationManager
{
    protected static string $relationship = 'kitAudits';

    protected static ?string $title = 'Audits';

    public function form(Schema $schema): Schema
    {
        // Editing audits is done via the dedicated KitAuditResource (with Repeater of items).
        // The relation manager is read-only listing only.
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('audit_date')->date()->sortable(),
                TextColumn::make('auditor.name')->label('Auditor')->placeholder('—'),
                TextColumn::make('items_count')
                    ->label('Items')
                    ->counts('items'),
                TextColumn::make('warehouse_items_count')
                    ->label('Warehouse replacements')
                    ->badge()
                    ->color(fn (?int $state): string => ($state ?? 0) > 0 ? 'warning' : 'gray')
                    ->state(fn (KitAudit $record): int => $record->items()->where('action', 'requires_warehouse_replacement')->count()),
                TextColumn::make('next_audit_date')->date()->placeholder('—'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->url(fn (KitAudit $record): string => route('filament.admin.resources.kit-audits.view', ['record' => $record->id])),
                EditAction::make()
                    ->url(fn (KitAudit $record): string => route('filament.admin.resources.kit-audits.edit', ['record' => $record->id])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('audit_date', 'desc');
    }
}
