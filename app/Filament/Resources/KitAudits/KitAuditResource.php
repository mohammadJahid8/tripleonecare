<?php

namespace App\Filament\Resources\KitAudits;

use App\Filament\Resources\KitAudits\Pages\CreateKitAudit;
use App\Filament\Resources\KitAudits\Pages\EditKitAudit;
use App\Filament\Resources\KitAudits\Pages\ListKitAudits;
use App\Filament\Resources\KitAudits\Pages\ViewKitAudit;
use App\Filament\Resources\KitAudits\Schemas\KitAuditForm;
use App\Filament\Resources\KitAudits\Schemas\KitAuditInfolist;
use App\Filament\Resources\KitAudits\Tables\KitAuditsTable;
use App\Models\KitAudit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class KitAuditResource extends Resource
{
    protected static ?string $model = KitAudit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Onsite Services';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Kit Audit';

    protected static ?string $navigationLabel = 'First Aid Kit Audits';

    public static function form(Schema $schema): Schema
    {
        return KitAuditForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return KitAuditInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KitAuditsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKitAudits::route('/'),
            'create' => CreateKitAudit::route('/create'),
            'view' => ViewKitAudit::route('/{record}'),
            'edit' => EditKitAudit::route('/{record}/edit'),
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
