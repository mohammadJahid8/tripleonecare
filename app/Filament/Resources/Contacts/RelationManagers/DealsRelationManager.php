<?php

namespace App\Filament\Resources\Contacts\RelationManagers;

use App\Authorization\CanonicalRoles;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DealsRelationManager extends RelationManager
{
    protected static string $relationship = 'deals';

    protected static ?string $title = 'Deals';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Select::make('pipeline_id')
                        ->label('Pipeline')
                        ->options(fn () => Pipeline::query()->orderBy('sort')->pluck('name', 'id')->all())
                        ->default(fn () => Pipeline::default()?->id)
                        ->required()
                        ->live()
                        ->columnSpan(1),
                    Select::make('stage_id')
                        ->label('Stage')
                        ->options(fn (callable $get) => $get('pipeline_id')
                            ? PipelineStage::query()->where('pipeline_id', $get('pipeline_id'))->orderBy('sort')->pluck('name', 'id')->all()
                            : [])
                        ->required()
                        ->columnSpan(1),
                    TextInput::make('value')
                        ->numeric()
                        ->prefix('$')
                        ->minValue(0)
                        ->columnSpan(1),
                    DatePicker::make('expected_close_at')
                        ->native(false)
                        ->columnSpan(1),
                    Select::make('owner_id')
                        ->label('Owner')
                        ->options(fn () => User::query()
                            ->whereHas('roles', fn (Builder $q) => $q->where('name', CanonicalRoles::OFFICE_ADMIN))
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->preload()
                        ->columnSpanFull(),
                ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('pipeline.name')->label('Pipeline')->toggleable(),
                TextColumn::make('stage.name')->label('Stage'),
                TextColumn::make('status')->badge(),
                TextColumn::make('value')->money('NZD')->sortable(),
                TextColumn::make('expected_close_at')->date()->placeholder('—')->sortable(),
                TextColumn::make('owner.name')->label('Owner')->placeholder('Unassigned')->toggleable(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
