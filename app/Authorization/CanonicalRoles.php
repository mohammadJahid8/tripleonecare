<?php

namespace App\Authorization;

final class CanonicalRoles
{
    public const SUPER_ADMIN = 'super_admin';

    public const MANAGEMENT = 'management';

    public const NSO_ADMIN = 'nso_admin';

    public const NSO_ACCOUNTS = 'nso_accounts';

    public const TRAINER = 'trainer';

    public const WAREHOUSE = 'warehouse';

    public const SALES = 'sales';

    /**
     * Human-friendly display labels for each role.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::SUPER_ADMIN => 'Super Admin',
            self::MANAGEMENT => 'Management',
            self::NSO_ADMIN => 'NSO – Admin',
            self::NSO_ACCOUNTS => 'NSO – Accounts',
            self::TRAINER => 'Trainers',
            self::WAREHOUSE => 'Warehouse',
            self::SALES => 'Sales',
        ];
    }

    public static function label(string $role): string
    {
        return self::labels()[$role] ?? ucwords(str_replace('_', ' ', $role));
    }

    /**
     * @return array<string, list<string>>
     */
    public static function defaultPermissions(): array
    {
        $p = CanonicalPermissions::class;

        return [
            self::SUPER_ADMIN => $p::all(),

            self::MANAGEMENT => [
                $p::BYPASS_REGION_SCOPE,
                $p::VIEW_RECORDS_GLOBALLY,
                $p::MANAGE_USERS,
                $p::MANAGE_SETTINGS,
                $p::MANAGE_SCHEDULE, $p::PUBLISH_SCHEDULE, $p::VIEW_SCHEDULE,
                $p::MANAGE_AED, $p::MANAGE_FAK, $p::MANAGE_VEHICLES, $p::MANAGE_EQUIPMENT,
                $p::MANAGE_CRM, $p::VIEW_CRM,
                $p::MANAGE_HR, $p::VIEW_HR,
            ],

            self::NSO_ADMIN => [
                $p::VIEW_RECORDS_GLOBALLY,
                $p::MANAGE_USERS,
                $p::VIEW_SCHEDULE,
                $p::MANAGE_CRM, $p::VIEW_CRM,
                $p::MANAGE_HR, $p::VIEW_HR,
            ],

            self::NSO_ACCOUNTS => [
                $p::VIEW_RECORDS_GLOBALLY,
                $p::VIEW_SCHEDULE,
                $p::VIEW_CRM,
                $p::MANAGE_HR, $p::VIEW_HR,
            ],

            self::TRAINER => [
                $p::VIEW_OWN_RECORDS_ONLY,
                $p::VIEW_SCHEDULE,
            ],

            self::WAREHOUSE => [
                $p::VIEW_RECORDS_GLOBALLY,
                $p::VIEW_SCHEDULE,
                $p::MANAGE_AED, $p::MANAGE_FAK, $p::MANAGE_VEHICLES, $p::MANAGE_EQUIPMENT,
            ],

            self::SALES => [
                $p::VIEW_RECORDS_GLOBALLY,
                $p::VIEW_SCHEDULE,
                $p::MANAGE_CRM, $p::VIEW_CRM,
            ],
        ];
    }

    /** @return list<string> */
    public static function all(): array
    {
        return [
            self::SUPER_ADMIN,
            self::MANAGEMENT,
            self::NSO_ADMIN,
            self::NSO_ACCOUNTS,
            self::TRAINER,
            self::WAREHOUSE,
            self::SALES,
        ];
    }
}
