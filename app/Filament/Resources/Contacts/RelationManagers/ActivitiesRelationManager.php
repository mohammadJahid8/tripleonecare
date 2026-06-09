<?php

namespace App\Filament\Resources\Contacts\RelationManagers;

use App\Enums\CrmActivityType;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'Activity timeline';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)->schema([
                    Select::make('type')
                        ->options(CrmActivityType::class)
                        ->required()
                        ->default(CrmActivityType::Note)
                        ->columnSpan(1),
                    DateTimePicker::make('occurred_at')
                        ->required()
                        ->default(now())
                        ->native(false)
                        ->columnSpan(1),
                    TextInput::make('title')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Textarea::make('body')
                        ->rows(4)
                        ->columnSpanFull(),
                ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')
                    ->badge()
                    ->icon(fn (CrmActivityType $state): Heroicon => $state->getIcon()),
                TextColumn::make('title')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('body')
                    ->limit(80)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('user.name')
                    ->label('By')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('occurred_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')->options(CrmActivityType::class)->multiple(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateDataUsing(fn (array $data): array => array_merge($data, [
                        'user_id' => auth()->id(),
                    ])),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('occurred_at', 'desc');
    }
}
