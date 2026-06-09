<?php

namespace App\Filament\Resources\Vehicles\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CostsRelationManager extends RelationManager
{
    protected static string $relationship = 'costs';

    protected static ?string $title = 'Costs';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                Select::make('kind')
                    ->options([
                        'repair' => 'Repair',
                        'maintenance' => 'Maintenance',
                        'fuel' => 'Fuel',
                        'insurance' => 'Insurance',
                        'other' => 'Other',
                    ])
                    ->required()
                    ->columnSpan(1),
                DatePicker::make('incurred_on')
                    ->label('Date')
                    ->default(now())
                    ->required()
                    ->columnSpan(1),
                TextInput::make('cost')
                    ->numeric()
                    ->step(0.01)
                    ->prefix('$')
                    ->minValue(0)
                    ->required()
                    ->columnSpan(1),
                Textarea::make('notes')
                    ->rows(3)
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('incurred_on')->label('Date')->date()->sortable(),
                TextColumn::make('kind')->badge(),
                TextColumn::make('cost')->money('NZD')->sortable(),
                TextColumn::make('user.name')->label('Logged by')->placeholder('—')->toggleable(),
                TextColumn::make('notes')->limit(60)->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('kind')->options([
                    'repair' => 'Repair',
                    'maintenance' => 'Maintenance',
                    'fuel' => 'Fuel',
                    'insurance' => 'Insurance',
                    'other' => 'Other',
                ]),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateDataUsing(function (array $data): array {
                        $data['user_id'] = auth()->id();

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('incurred_on', 'desc');
    }
}
