<?php

namespace App\Filament\Resources\Contacts\RelationManagers;

use App\Models\Region;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LocationsRelationManager extends RelationManager
{
    protected static string $relationship = 'locations';

    protected static ?string $title = 'Locations';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)->schema([
                    TextInput::make('name')
                        ->label('Location name')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    TextInput::make('address_line')
                        ->label('Address')
                        ->columnSpanFull(),
                    TextInput::make('city')->columnSpan(1),
                    TextInput::make('postcode')->maxLength(16)->columnSpan(1),
                    Select::make('region_id')
                        ->label('Region')
                        ->options(fn () => Region::query()->pluck('name', 'id'))
                        ->searchable()
                        ->columnSpanFull(),
                    TextInput::make('contact_person')->columnSpan(1),
                    TextInput::make('contact_phone')->maxLength(32)->columnSpan(1),
                    TextInput::make('contact_email')->email()->columnSpanFull(),
                    Textarea::make('notes')->rows(2)->columnSpanFull(),
                ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('city')->placeholder('—')->toggleable(),
                TextColumn::make('region.name')->label('Region')->placeholder('—')->toggleable(),
                TextColumn::make('contact_person')->placeholder('—')->toggleable(),
                TextColumn::make('contact_phone')->placeholder('—')->toggleable(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('name');
    }
}
