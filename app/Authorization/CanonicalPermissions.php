<?php

namespace App\Authorization;

final class CanonicalPermissions
{
    public const BYPASS_REGION_SCOPE = 'bypass-region-scope';

    public const VIEW_RECORDS_GLOBALLY = 'view-records-globally';

    public const VIEW_OWN_RECORDS_ONLY = 'view-own-records-only';

    public const MANAGE_USERS = 'manage-users';

    public const MANAGE_ROLES = 'manage-roles';

    public const MANAGE_SETTINGS = 'manage-settings';

    public const MANAGE_SCHEDULE = 'manage-schedule';

    public const PUBLISH_SCHEDULE = 'publish-schedule';

    public const VIEW_SCHEDULE = 'view-schedule';

    public const MANAGE_AED = 'manage-aed';

    public const MANAGE_FAK = 'manage-fak';

    public const MANAGE_VEHICLES = 'manage-vehicles';

    public const MANAGE_EQUIPMENT = 'manage-equipment';

    public const MANAGE_CRM = 'manage-crm';

    public const VIEW_CRM = 'view-crm';

    public const MANAGE_HR = 'manage-hr';

    public const VIEW_HR = 'view-hr';

    /** @return list<string> */
    public static function all(): array
    {
        return [
            self::BYPASS_REGION_SCOPE,
            self::VIEW_RECORDS_GLOBALLY,
            self::VIEW_OWN_RECORDS_ONLY,
            self::MANAGE_USERS,
            self::MANAGE_ROLES,
            self::MANAGE_SETTINGS,
            self::MANAGE_SCHEDULE,
            self::PUBLISH_SCHEDULE,
            self::VIEW_SCHEDULE,
            self::MANAGE_AED,
            self::MANAGE_FAK,
            self::MANAGE_VEHICLES,
            self::MANAGE_EQUIPMENT,
            self::MANAGE_CRM,
            self::VIEW_CRM,
            self::MANAGE_HR,
            self::VIEW_HR,
        ];
    }
}
