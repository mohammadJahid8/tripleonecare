<?php

namespace App\Filament\Resources\AllowanceTypes;

use App\Filament\Clusters\Settings\SettingsCluster;
use App\Filament\Resources\AllowanceTypes\Pages\CreateAllowanceType;
use App\Filament\Resources\AllowanceTypes\Pages\EditAllowanceType;
use App\Filament\Resources\AllowanceTypes\Pages\ListAllowanceTypes;
use App\Models\AllowanceType;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class AllowanceTypeResource extends Resource
{
    protected static ?string $model = AllowanceType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?string $cluster = SettingsCluster::class;

    protected static ?int $navigationSort = 14;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)->schema([
                    TextInput::make('name')
                        ->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, $set, $get) => $get('slug')
                            ? null
                            : $set('slug', Str::slug($state ?? '')))
                        ->columnSpan(1),
                    TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->columnSpan(1),
                    Select::make('calculation')
                        ->options([
                            'fixed' => 'Fixed amount',
                            'mileage' => 'Per kilometre',
                            'per_row' => 'Manual per row',
                        ])
                        ->default('fixed')
                        ->required()
                        ->columnSpan(1),
                    TextInput::make('default_amount')
                        ->numeric()
                        ->step(0.01)
                        ->prefix('$')
                        ->columnSpan(1),
                    Toggle::make('uses_mileage')
                        ->default(false)
                        ->columnSpan(1),
                    Toggle::make('is_active')
                        ->default(true)
                        ->columnSpan(1),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('calculation')->badge(),
                TextColumn::make('default_amount')->money('NZD')->placeholder('—'),
                IconColumn::make('uses_mileage')->boolean(),
                IconColumn::make('is_active')->boolean(),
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
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAllowanceTypes::route('/'),
            'create' => CreateAllowanceType::route('/create'),
            'edit' => EditAllowanceType::route('/{record}/edit'),
        ];
    }
}
