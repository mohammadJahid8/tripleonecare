<?php

namespace App\Filament\Resources\KitInstances;

use App\Filament\Resources\KitInstances\Pages\CreateKitInstance;
use App\Filament\Resources\KitInstances\Pages\EditKitInstance;
use App\Filament\Resources\KitInstances\Pages\ListKitInstances;
use App\Filament\Resources\KitInstances\Pages\ViewKitInstance;
use App\Filament\Resources\KitInstances\RelationManagers\KitAuditsRelationManager;
use App\Filament\Resources\KitInstances\Schemas\KitInstanceForm;
use App\Filament\Resources\KitInstances\Schemas\KitInstanceInfolist;
use App\Filament\Resources\KitInstances\Tables\KitInstancesTable;
use App\Models\KitInstance;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class KitInstanceResource extends Resource
{
    protected static ?string $model = KitInstance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Warehouse';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'First Aid Kits';

    protected static ?string $modelLabel = 'Kit Instance';

    public static function form(Schema $schema): Schema
    {
        return KitInstanceForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return KitInstanceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KitInstancesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            KitAuditsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKitInstances::route('/'),
            'create' => CreateKitInstance::route('/create'),
            'view' => ViewKitInstance::route('/{record}'),
            'edit' => EditKitInstance::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
