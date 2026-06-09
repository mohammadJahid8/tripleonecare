<?php

namespace App\Filament\Resources\KitTypes;

use App\Filament\Clusters\Settings\SettingsCluster;
use App\Filament\Resources\KitTypes\Pages\CreateKitType;
use App\Filament\Resources\KitTypes\Pages\EditKitType;
use App\Filament\Resources\KitTypes\Pages\ListKitTypes;
use App\Models\KitType;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class KitTypeResource extends Resource
{
    protected static ?string $model = KitType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $cluster = SettingsCluster::class;

    protected static ?int $navigationSort = 13;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, $set, $get) => $get('slug')
                                ? null
                                : $set('slug', Str::slug($state ?? '')))
                            ->columnSpanFull(),
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->columnSpanFull(),
                        TextInput::make('code')
                            ->maxLength(64)
                            ->columnSpanFull(),
                        Select::make('mode')
                            ->options([
                                'boolean' => 'Boolean (CON/RE/TB)',
                                'numeric' => 'Numeric (SUG/IN/ORD)',
                            ])
                            ->required()
                            ->default('boolean')
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
                Section::make('Items')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('items')
                            ->schema([
                                TextInput::make('item')
                                    ->required()
                                    ->columnSpan(4),
                                TextInput::make('qty')
                                    ->required()
                                    ->columnSpan(1),
                            ])
                            ->columns(5)
                            ->reorderable()
                            ->addable()
                            ->deletable()
                            ->cloneable()
                            ->itemLabel(fn (array $state): ?string => $state['item'] ?? null)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('code')->toggleable(),
                TextColumn::make('mode')->badge(),
                TextColumn::make('items')
                    ->label('Items')
                    ->getStateUsing(fn (KitType $record): int => count($record->items ?? []))
                    ->numeric()
                    ->alignCenter(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active'),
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
            'index' => ListKitTypes::route('/'),
            'create' => CreateKitType::route('/create'),
            'edit' => EditKitType::route('/{record}/edit'),
        ];
    }
}
