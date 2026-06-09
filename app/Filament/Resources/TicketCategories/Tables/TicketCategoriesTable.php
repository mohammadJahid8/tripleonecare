<?php

namespace App\Filament\Resources\TicketCategories\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TicketCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->toggleable(),
                ColorColumn::make('color'),
                TextColumn::make('defaultAssignee.name')
                    ->label('Default assignee')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('default_due_hours')
                    ->label('SLA')
                    ->suffix(' h')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('tickets_count')
                    ->label('Tickets')
                    ->counts('tickets'),
                TextColumn::make('sort')
                    ->sortable(),
            ])
            ->defaultSort('sort')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
