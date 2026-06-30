<?php

namespace App\Filament\Hr\Resources\Employees;

use App\Authorization\CanonicalRoles;
use App\Enums\OnboardingStatus;
use App\Filament\Hr\Resources\Employees\Pages\EditEmployee;
use App\Filament\Hr\Resources\Employees\Pages\ListEmployees;
use App\Filament\Hr\Resources\Employees\Pages\ViewEmployee;
use App\Filament\Hr\Resources\Employees\Schemas\EmployeeForm;
use App\Filament\Hr\Resources\Employees\Schemas\EmployeeInfolist;
use App\Filament\Hr\Resources\Employees\Tables\EmployeesTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Directory of onboarded staff. This is a READ-ONLY view over the User model:
 * a user appears here automatically once their onboarding_status is Onboarded
 * (see StaffProfile::promoteCandidateToUser). There is no separate "employees"
 * table — the User record is the single source of truth.
 *
 * Access is role-based (not the drifting Shield permissions): super_admin,
 * management, quality_assurance, and nso_admin can VIEW employee details —
 * including teaching authorisation. Only super_admin, management, and
 * quality_assurance can EDIT (nso_admin is read-only). Teaching authorisation
 * itself is still edited only on the admin Users form (super admin).
 */
class EmployeeResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Company';

    protected static ?string $navigationLabel = 'Employees';

    protected static ?string $modelLabel = 'employee';

    protected static ?string $pluralModelLabel = 'employees';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 10;

    /** Roles that can view the employee directory (read). */
    private const VIEW_ROLES = [
        CanonicalRoles::SUPER_ADMIN,
        CanonicalRoles::MANAGEMENT,
        CanonicalRoles::NSO_ADMIN,
        'quality_assurance',
    ];

    /** Roles that can edit employees (nso_admin is intentionally view-only). */
    private const EDIT_ROLES = [
        CanonicalRoles::SUPER_ADMIN,
        CanonicalRoles::MANAGEMENT,
        'quality_assurance',
    ];

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole(self::VIEW_ROLES) ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->hasAnyRole(self::VIEW_ROLES) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->hasAnyRole(self::EDIT_ROLES) ?? false;
    }

    public static function canCreate(): bool
    {
        // Employees are created via the admin Users area, not here.
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        // Company-wide directory: HR viewers (incl. NSO Admin, who has no region
        // bypass) must see all onboarded staff, so the region scope is dropped here.
        return parent::getEloquentQuery()
            ->withoutGlobalScope('belongsToRegion')
            ->where('onboarding_status', OnboardingStatus::Onboarded)
            ->with(['department', 'region', 'directManager', 'staffProfile', 'authorisedCourses']);
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getEloquentQuery()->count();
    }

    public static function form(Schema $schema): Schema
    {
        return EmployeeForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return EmployeeInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployees::route('/'),
            'view' => ViewEmployee::route('/{record}'),
            'edit' => EditEmployee::route('/{record}/edit'),
        ];
    }
}
