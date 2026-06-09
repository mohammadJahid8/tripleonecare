<?php

namespace App\Filament\Resources\AedDevices;

use App\Filament\Resources\AedDevices\Pages\CreateAedDevice;
use App\Filament\Resources\AedDevices\Pages\EditAedDevice;
use App\Filament\Resources\AedDevices\Pages\ListAedDevices;
use App\Filament\Resources\AedDevices\Pages\ViewAedDevice;
use App\Filament\Resources\AedDevices\RelationManagers\ConsumablesRelationManager;
use App\Filament\Resources\AedDevices\Schemas\AedDeviceForm;
use App\Filament\Resources\AedDevices\Schemas\AedDeviceInfolist;
use App\Filament\Resources\AedDevices\Tables\AedDevicesTable;
use App\Models\AedDevice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class AedDeviceResource extends Resource
{
    protected static ?string $model = AedDevice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Warehouse';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'AED Devices';

    protected static ?string $modelLabel = 'AED Device';

    protected static ?string $recordTitleAttribute = 'serial';

    public static function form(Schema $schema): Schema
    {
        return AedDeviceForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AedDeviceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AedDevicesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ConsumablesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAedDevices::route('/'),
            'create' => CreateAedDevice::route('/create'),
            'view' => ViewAedDevice::route('/{record}'),
            'edit' => EditAedDevice::route('/{record}/edit'),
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
