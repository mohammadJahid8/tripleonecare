<?php

namespace App\Filament\Resources\Vehicles\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ChecksheetsRelationManager extends RelationManager
{
    protected static string $relationship = 'checksheets';

    protected static ?string $title = 'Checksheets';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('checked_at')->date()->sortable(),
                TextColumn::make('user.name')->label('Driver')->searchable(),
                TextColumn::make('odometer_km')->numeric()->placeholder('—')->toggleable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->url(fn () => route('filament.admin.resources.vehicle-checksheets.create')),
            ])
            ->recordActions([
                EditAction::make()
                    ->url(fn ($record) => route('filament.admin.resources.vehicle-checksheets.edit', $record)),
            ])
            ->defaultSort('checked_at', 'desc');
    }
}
