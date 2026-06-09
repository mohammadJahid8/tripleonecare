<?php

namespace App\Filament\Resources\AedDevices\RelationManagers;

use App\Models\AedConsumable;
use App\Support\ExpiryColor;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

class ConsumablesRelationManager extends RelationManager
{
    protected static string $relationship = 'consumables';

    protected static ?string $title = 'Consumables';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)->schema([
                    Select::make('kind')
                        ->options([
                            'battery' => 'Battery',
                            'pads' => 'Pads',
                        ])
                        ->required()
                        ->columnSpan(1),
                    TextInput::make('serial')
                        ->maxLength(120)
                        ->columnSpan(1),
                    DatePicker::make('purchase_date')
                        ->columnSpan(1),
                    TextInput::make('tidy_sale_number')
                        ->label('Tidy sale #')
                        ->maxLength(64)
                        ->columnSpan(1),
                    DatePicker::make('expiry_date')
                        ->required()
                        ->columnSpan(1),
                    DateTimePicker::make('replaced_at')
                        ->columnSpan(1),
                ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('serial')
            ->columns([
                TextColumn::make('kind')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'battery' => 'warning',
                        'pads' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('serial')->searchable()->placeholder('—'),
                TextColumn::make('expiry_date')
                    ->sortable()
                    ->badge()
                    ->color(fn ($state): string => ExpiryColor::forDate($state ? Carbon::parse($state) : null))
                    ->formatStateUsing(fn ($state): string => ExpiryColor::forDateLabel($state ? Carbon::parse($state) : null)),
                TextColumn::make('replaced_at')->dateTime()->placeholder('—')->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (AedConsumable $record): string => $record->replaced_at === null ? 'current' : 'replaced')
                    ->color(fn (string $state): string => $state === 'current' ? 'success' : 'gray'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Add consumable')
                    ->mutateDataUsing(function (array $data): array {
                        if (request()->query('kind') !== null && empty($data['kind'])) {
                            $data['kind'] = (string) request()->query('kind');
                        }

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('markReplaced')
                    ->label('Mark replaced')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->visible(fn (AedConsumable $record): bool => $record->replaced_at === null)
                    ->requiresConfirmation()
                    ->modalDescription('This will set the replacement timestamp to now.')
                    ->action(fn (AedConsumable $record) => $record->update(['replaced_at' => now()])),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('expiry_date');
    }
}
