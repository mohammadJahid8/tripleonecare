<?php

namespace App\Filament\Resources\VehicleChecksheets;

use App\Filament\Resources\VehicleChecksheets\Pages\CreateVehicleChecksheet;
use App\Filament\Resources\VehicleChecksheets\Pages\EditVehicleChecksheet;
use App\Filament\Resources\VehicleChecksheets\Pages\ListVehicleChecksheets;
use App\Filament\Resources\VehicleChecksheets\Schemas\VehicleChecksheetForm;
use App\Filament\Resources\VehicleChecksheets\Tables\VehicleChecksheetsTable;
use App\Models\VehicleChecksheet;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class VehicleChecksheetResource extends Resource
{
    protected static ?string $model = VehicleChecksheet::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Employee Services';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Vehicle Checksheet';

    public static function form(Schema $schema): Schema
    {
        return VehicleChecksheetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VehicleChecksheetsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVehicleChecksheets::route('/'),
            'create' => CreateVehicleChecksheet::route('/create'),
            'edit' => EditVehicleChecksheet::route('/{record}/edit'),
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
