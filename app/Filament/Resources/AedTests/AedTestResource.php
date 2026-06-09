<?php

namespace App\Filament\Resources\AedTests;

use App\Filament\Resources\AedTests\Pages\CreateAedTest;
use App\Filament\Resources\AedTests\Pages\EditAedTest;
use App\Filament\Resources\AedTests\Pages\ListAedTests;
use App\Filament\Resources\AedTests\Schemas\AedTestForm;
use App\Filament\Resources\AedTests\Tables\AedTestsTable;
use App\Models\AedTest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class AedTestResource extends Resource
{
    protected static ?string $model = AedTest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'AED';

    protected static ?int $navigationSort = 9;

    protected static ?string $modelLabel = 'AED Test (legacy)';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return AedTestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AedTestsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAedTests::route('/'),
            'create' => CreateAedTest::route('/create'),
            'edit' => EditAedTest::route('/{record}/edit'),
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
