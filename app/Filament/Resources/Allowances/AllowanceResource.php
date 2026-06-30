<?php

namespace App\Filament\Resources\Allowances;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\Allowances\Pages\CreateAllowance;
use App\Filament\Resources\Allowances\Pages\EditAllowance;
use App\Filament\Resources\Allowances\Pages\ListAllowances;
use App\Filament\Resources\Allowances\Schemas\AllowanceForm;
use App\Filament\Resources\Allowances\Tables\AllowancesTable;
use App\Models\Allowance;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class AllowanceResource extends Resource
{
    protected static ?string $model = Allowance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static string|UnitEnum|null $navigationGroup = 'Employee Services';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return AllowanceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AllowancesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAllowances::route('/'),
            'create' => CreateAllowance::route('/create'),
            'edit' => EditAllowance::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user instanceof User && ! $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::MANAGEMENT])) {
            $query->where('user_id', $user->getKey());
        }

        return $query;
    }
}
