<?php

namespace App\Filament\Resources\Timesheets;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\Timesheets\Pages\CreateTimesheet;
use App\Filament\Resources\Timesheets\Pages\EditTimesheet;
use App\Filament\Resources\Timesheets\Pages\ListTimesheets;
use App\Filament\Resources\Timesheets\Pages\ViewTimesheet;
use App\Filament\Resources\Timesheets\Schemas\TimesheetForm;
use App\Filament\Resources\Timesheets\Schemas\TimesheetInfolist;
use App\Filament\Resources\Timesheets\Tables\TimesheetsTable;
use App\Models\Timesheet;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class TimesheetResource extends Resource
{
    protected static ?string $model = Timesheet::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Employee Services';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return TimesheetForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TimesheetInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TimesheetsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTimesheets::route('/'),
            'create' => CreateTimesheet::route('/create'),
            'view' => ViewTimesheet::route('/{record}'),
            'edit' => EditTimesheet::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    /**
     * Staff see their own timesheets; managers also see their direct reports';
     * site admins see everything.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user instanceof User || self::isSiteAdmin($user)) {
            return $query;
        }

        $reportIds = $user->directReports()
            ->withoutGlobalScope('belongsToRegion')
            ->pluck('id')
            ->all();

        return $query->where(function (Builder $inner) use ($user, $reportIds): void {
            $inner->where('user_id', $user->getKey());

            if ($reportIds !== []) {
                $inner->orWhereIn('user_id', $reportIds);
            }
        });
    }

    public static function isSiteAdmin(?User $user = null): bool
    {
        $user ??= auth()->user();

        return $user instanceof User
            && $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::MANAGEMENT]);
    }

    /**
     * Approve / reject is available to the submitter's direct manager or a site admin.
     */
    public static function canReview(Timesheet $timesheet): bool
    {
        $user = auth()->user();

        return $user instanceof User && $timesheet->isReviewableBy($user);
    }
}
