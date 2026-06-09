<?php

namespace App\Filament\Hr\Resources\PolicyHrs;

use App\Filament\Hr\Resources\PolicyHrs\Pages\CreatePolicyHr;
use App\Filament\Hr\Resources\PolicyHrs\Pages\EditPolicyHr;
use App\Filament\Hr\Resources\PolicyHrs\Pages\ListPolicyHrs;
use App\Filament\Hr\Resources\PolicyHrs\Schemas\PolicyHrForm;
use App\Filament\Hr\Resources\PolicyHrs\Tables\PolicyHrsTable;
use App\Models\PolicyHr;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PolicyHrResource extends Resource
{
    protected static ?string $model = PolicyHr::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Onboarding';

    protected static ?string $navigationLabel = 'Policies';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return PolicyHrForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PolicyHrsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPolicyHrs::route('/'),
            'create' => CreatePolicyHr::route('/create'),
            'edit' => EditPolicyHr::route('/{record}/edit'),
        ];
    }
}
