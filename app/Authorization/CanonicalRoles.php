<?php

namespace App\Authorization;

final class CanonicalRoles
{
    public const SUPER_ADMIN = 'super_admin';

    public const NATIONAL_MANAGEMENT = 'national_management';

    public const REGIONAL_MANAGEMENT = 'regional_management';

    public const OFFICE_ADMIN = 'office_admin';

    public const TRAINER = 'trainer';

    public const EMPLOYEE = 'employee';

    /**
     * @return array<string, list<string>>
     */
    public static function defaultPermissions(): array
    {
        $p = CanonicalPermissions::class;

        return [
            self::SUPER_ADMIN => $p::all(),

            self::NATIONAL_MANAGEMENT => [
                $p::BYPASS_REGION_SCOPE,
                $p::VIEW_RECORDS_GLOBALLY,
                $p::MANAGE_USERS,
                $p::MANAGE_SETTINGS,
                $p::MANAGE_SCHEDULE, $p::PUBLISH_SCHEDULE, $p::VIEW_SCHEDULE,
                $p::MANAGE_AED, $p::MANAGE_FAK, $p::MANAGE_VEHICLES, $p::MANAGE_EQUIPMENT,
                $p::MANAGE_CRM, $p::VIEW_CRM,
                $p::MANAGE_HR, $p::VIEW_HR,
            ],

            self::REGIONAL_MANAGEMENT => [
                $p::VIEW_RECORDS_GLOBALLY,
                $p::MANAGE_SCHEDULE, $p::PUBLISH_SCHEDULE, $p::VIEW_SCHEDULE,
                $p::MANAGE_AED, $p::MANAGE_FAK, $p::MANAGE_VEHICLES, $p::MANAGE_EQUIPMENT,
                $p::MANAGE_CRM, $p::VIEW_CRM,
                $p::VIEW_HR,
            ],

            self::OFFICE_ADMIN => [
                $p::VIEW_RECORDS_GLOBALLY,
                $p::VIEW_SCHEDULE,
                $p::MANAGE_CRM, $p::VIEW_CRM,
                $p::MANAGE_HR, $p::VIEW_HR,
            ],

            self::TRAINER => [
                $p::VIEW_SCHEDULE,
            ],

            self::EMPLOYEE => [
                $p::VIEW_OWN_RECORDS_ONLY,
                $p::VIEW_SCHEDULE,
            ],
        ];
    }

    /** @return list<string> */
    public static function all(): array
    {
        return [
            self::SUPER_ADMIN,
            self::NATIONAL_MANAGEMENT,
            self::REGIONAL_MANAGEMENT,
            self::OFFICE_ADMIN,
            self::TRAINER,
            self::EMPLOYEE,
        ];
    }
}
