<?php

namespace Database\Seeders;

use App\Authorization\CanonicalRoles;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class FormsPermissionSeeder extends Seeder
{
    /**
     * Grants baseline Shield-style resource permissions per BRD §4.6.
     * - All staff submit Forms per assignment; National/Regional Management approve+delete.
     * - Office Admin (formerly Sales/NTM/NSO) participates in CRM (view/create/update).
     * - Trainer (formerly Instructors) views Schedules.
     * - National/Regional Management get full CRM + Schedule + Ticket CRUD.
     * Super Admin already has everything via intercept_gate.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $formsPerms = [
            'ViewAny:Reimbursement', 'View:Reimbursement', 'Create:Reimbursement', 'Update:Reimbursement',
            'ViewAny:Allowance', 'View:Allowance', 'Create:Allowance', 'Update:Allowance',
            'ViewAny:AedTest', 'View:AedTest', 'Create:AedTest', 'Update:AedTest',
            'ViewAny:AedDevice', 'View:AedDevice', 'Create:AedDevice', 'Update:AedDevice',
            'ViewAny:AedAudit', 'View:AedAudit', 'Create:AedAudit', 'Update:AedAudit',
            'ViewAny:AedConsumable', 'View:AedConsumable', 'Create:AedConsumable', 'Update:AedConsumable',
            'ViewAny:FirstAidAudit', 'View:FirstAidAudit', 'Create:FirstAidAudit', 'Update:FirstAidAudit',
            'ViewAny:KitInstance', 'View:KitInstance', 'Create:KitInstance', 'Update:KitInstance',
            'ViewAny:KitAudit', 'View:KitAudit', 'Create:KitAudit', 'Update:KitAudit',
            'ViewAny:KitAuditItem', 'View:KitAuditItem', 'Create:KitAuditItem', 'Update:KitAuditItem',
            'ViewAny:VehicleChecksheet', 'View:VehicleChecksheet', 'Create:VehicleChecksheet', 'Update:VehicleChecksheet',
            'ViewAny:Vehicle', 'View:Vehicle',
            'ViewAny:CustomerLocation', 'View:CustomerLocation', 'Create:CustomerLocation', 'Update:CustomerLocation',
            'ViewAny:KitType', 'View:KitType',
            'ViewAny:AllowanceType', 'View:AllowanceType',
        ];

        $formsManagerExtras = [
            'Delete:Reimbursement', 'DeleteAny:Reimbursement',
            'Delete:Allowance', 'DeleteAny:Allowance',
            'Delete:AedTest', 'DeleteAny:AedTest',
            'Delete:AedDevice', 'DeleteAny:AedDevice',
            'Delete:AedAudit', 'DeleteAny:AedAudit',
            'Delete:AedConsumable', 'DeleteAny:AedConsumable',
            'Delete:FirstAidAudit', 'DeleteAny:FirstAidAudit',
            'Delete:KitInstance', 'DeleteAny:KitInstance',
            'Delete:KitAudit', 'DeleteAny:KitAudit',
            'Delete:KitAuditItem', 'DeleteAny:KitAuditItem',
            'Delete:VehicleChecksheet', 'DeleteAny:VehicleChecksheet',
            'Delete:CustomerLocation', 'DeleteAny:CustomerLocation',
            'Create:Vehicle', 'Update:Vehicle', 'Delete:Vehicle', 'DeleteAny:Vehicle',
            'Create:KitType', 'Update:KitType', 'Delete:KitType',
            'Create:AllowanceType', 'Update:AllowanceType', 'Delete:AllowanceType',
        ];

        $crmViewPerms = [
            'ViewAny:Pipeline', 'View:Pipeline',
            'ViewAny:Contact', 'View:Contact', 'Create:Contact', 'Update:Contact',
            'ViewAny:Deal', 'View:Deal', 'Create:Deal', 'Update:Deal',
            'ViewAny:CrmActivity', 'View:CrmActivity', 'Create:CrmActivity', 'Update:CrmActivity',
        ];

        $crmManagerExtras = [
            'Create:Pipeline', 'Update:Pipeline', 'Delete:Pipeline', 'DeleteAny:Pipeline',
            'Delete:Contact', 'DeleteAny:Contact',
            'Delete:Deal', 'DeleteAny:Deal',
            'Delete:CrmActivity', 'DeleteAny:CrmActivity',
        ];

        $ticketPerms = [
            'ViewAny:Ticket', 'View:Ticket', 'Create:Ticket', 'Update:Ticket',
            'ViewAny:TicketCategory', 'View:TicketCategory',
            'ViewAny:TicketReply', 'View:TicketReply', 'Create:TicketReply', 'Update:TicketReply',
            'ViewAny:TicketAttachment', 'View:TicketAttachment', 'Create:TicketAttachment',
        ];

        $ticketManagerExtras = [
            'Create:TicketCategory', 'Update:TicketCategory', 'Delete:TicketCategory', 'DeleteAny:TicketCategory',
            'Delete:Ticket', 'DeleteAny:Ticket',
            'Delete:TicketReply', 'DeleteAny:TicketReply',
            'Delete:TicketAttachment', 'DeleteAny:TicketAttachment',
        ];

        $schedulePerms = [
            'ViewAny:Schedule', 'View:Schedule',
        ];

        $scheduleManagerExtras = [
            'Create:Schedule', 'Update:Schedule', 'Delete:Schedule', 'DeleteAny:Schedule',
        ];

        $allPerms = array_unique(array_merge(
            $formsPerms, $formsManagerExtras,
            $crmViewPerms, $crmManagerExtras,
            $ticketPerms, $ticketManagerExtras,
            $schedulePerms, $scheduleManagerExtras,
        ));

        foreach ($allPerms as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $grantTo = function (string $roleName, array $perms): void {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            if (! $role) {
                return;
            }
            $role->givePermissionTo($perms);
        };

        // Forms: all staff submit; managers (National/Regional) approve+delete.
        foreach ([
            CanonicalRoles::NATIONAL_MANAGEMENT,
            CanonicalRoles::REGIONAL_MANAGEMENT,
            CanonicalRoles::OFFICE_ADMIN,
            CanonicalRoles::TRAINER,
            CanonicalRoles::EMPLOYEE,
        ] as $role) {
            $grantTo($role, $formsPerms);
        }
        $grantTo(CanonicalRoles::NATIONAL_MANAGEMENT, $formsManagerExtras);
        $grantTo(CanonicalRoles::REGIONAL_MANAGEMENT, $formsManagerExtras);

        // CRM: Office Admin participates; Management has full CRUD.
        $grantTo(CanonicalRoles::OFFICE_ADMIN, $crmViewPerms);
        $grantTo(CanonicalRoles::REGIONAL_MANAGEMENT, array_merge($crmViewPerms, $crmManagerExtras));
        $grantTo(CanonicalRoles::NATIONAL_MANAGEMENT, array_merge($crmViewPerms, $crmManagerExtras));

        // Tickets: all staff use; Management has CRUD on categories + delete tickets.
        foreach ([
            CanonicalRoles::NATIONAL_MANAGEMENT,
            CanonicalRoles::REGIONAL_MANAGEMENT,
            CanonicalRoles::OFFICE_ADMIN,
            CanonicalRoles::TRAINER,
            CanonicalRoles::EMPLOYEE,
        ] as $role) {
            $grantTo($role, $ticketPerms);
        }
        $grantTo(CanonicalRoles::NATIONAL_MANAGEMENT, $ticketManagerExtras);
        $grantTo(CanonicalRoles::REGIONAL_MANAGEMENT, $ticketManagerExtras);

        // Schedule: all staff view; Management+Trainer manage as appropriate.
        foreach ([
            CanonicalRoles::NATIONAL_MANAGEMENT,
            CanonicalRoles::REGIONAL_MANAGEMENT,
            CanonicalRoles::OFFICE_ADMIN,
            CanonicalRoles::TRAINER,
            CanonicalRoles::EMPLOYEE,
        ] as $role) {
            $grantTo($role, $schedulePerms);
        }
        $grantTo(CanonicalRoles::NATIONAL_MANAGEMENT, $scheduleManagerExtras);
        $grantTo(CanonicalRoles::REGIONAL_MANAGEMENT, $scheduleManagerExtras);

        $this->command?->info('Resource permissions seeded for canonical roles.');
    }
}
