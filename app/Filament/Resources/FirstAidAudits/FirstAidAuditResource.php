<?php

namespace App\Filament\Resources\FirstAidAudits;

use App\Filament\Resources\FirstAidAudits\Pages\CreateFirstAidAudit;
use App\Filament\Resources\FirstAidAudits\Pages\EditFirstAidAudit;
use App\Filament\Resources\FirstAidAudits\Pages\ListFirstAidAudits;
use App\Filament\Resources\FirstAidAudits\Schemas\FirstAidAuditForm;
use App\Filament\Resources\FirstAidAudits\Tables\FirstAidAuditsTable;
use App\Models\FirstAidAudit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class FirstAidAuditResource extends Resource
{
    protected static ?string $model = FirstAidAudit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Employee Services';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'First Aid Kit Audit';

    /**
     * Legacy resource — replaced by KitAuditResource (3-entity rebuild).
     * Routes stay reachable for any archived links, but it's hidden from the sidebar.
     */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return FirstAidAuditForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FirstAidAuditsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFirstAidAudits::route('/'),
            'create' => CreateFirstAidAudit::route('/create'),
            'edit' => EditFirstAidAudit::route('/{record}/edit'),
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
