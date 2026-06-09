<?php

namespace App\Filament\Hr\Resources\CandidateHrs;

use App\Filament\Hr\Resources\CandidateHrs\Pages\CandidatePipeline;
use App\Filament\Hr\Resources\CandidateHrs\Pages\CreateCandidateHr;
use App\Filament\Hr\Resources\CandidateHrs\Pages\EditCandidateHr;
use App\Filament\Hr\Resources\CandidateHrs\Pages\ListCandidateHrs;
use App\Filament\Hr\Resources\CandidateHrs\Pages\ViewCandidateHr;
use App\Filament\Hr\Resources\CandidateHrs\RelationManagers\DocumentsRelationManager;
use App\Filament\Hr\Resources\CandidateHrs\RelationManagers\MessagesRelationManager;
use App\Filament\Hr\Resources\CandidateHrs\RelationManagers\OnboardingProgressRelationManager;
use App\Filament\Hr\Resources\CandidateHrs\Schemas\CandidateHrForm;
use App\Filament\Hr\Resources\CandidateHrs\Schemas\CandidateHrInfolist;
use App\Filament\Hr\Resources\CandidateHrs\Tables\CandidateHrsTable;
use App\Models\CandidateHr;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class CandidateHrResource extends Resource
{
    protected static ?string $model = CandidateHr::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Recruitment';

    protected static ?string $navigationLabel = 'Candidates';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'location'];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function form(Schema $schema): Schema
    {
        return CandidateHrForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CandidateHrInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CandidateHrsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            OnboardingProgressRelationManager::class,
            DocumentsRelationManager::class,
            MessagesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCandidateHrs::route('/'),
            'pipeline' => CandidatePipeline::route('/pipeline'),
            'create' => CreateCandidateHr::route('/create'),
            'view' => ViewCandidateHr::route('/{record}'),
            'edit' => EditCandidateHr::route('/{record}/edit'),
        ];
    }
}
