<?php

namespace App\Filament\Resources\AedAudits;

use App\Filament\Resources\AedAudits\Pages\CreateAedAudit;
use App\Filament\Resources\AedAudits\Pages\EditAedAudit;
use App\Filament\Resources\AedAudits\Pages\ListAedAudits;
use App\Filament\Resources\AedAudits\Pages\ViewAedAudit;
use App\Filament\Resources\AedAudits\Schemas\AedAuditForm;
use App\Filament\Resources\AedAudits\Schemas\AedAuditInfolist;
use App\Filament\Resources\AedAudits\Tables\AedAuditsTable;
use App\Models\AedAudit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class AedAuditResource extends Resource
{
    protected static ?string $model = AedAudit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Onsite Services';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'AED Audit';

    public static function form(Schema $schema): Schema
    {
        return AedAuditForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AedAuditInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AedAuditsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAedAudits::route('/'),
            'create' => CreateAedAudit::route('/create'),
            'view' => ViewAedAudit::route('/{record}'),
            'edit' => EditAedAudit::route('/{record}/edit'),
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
