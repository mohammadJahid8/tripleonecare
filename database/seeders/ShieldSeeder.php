<?php

namespace Database\Seeders;

use App\Authorization\CanonicalRoles;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class ShieldSeeder extends Seeder
{
    /**
     * Seeds Shield's per-Resource CRUD permissions and attaches them all to
     * the canonical super_admin role. Legacy role names are intentionally not
     * created here — canonical roles live in RolesAndPermissionsSeeder.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $crudPermissions = $this->canonicalCrudPermissions();

        /** @var Model $permissionModel */
        $permissionModel = Utils::getPermissionModel();
        /** @var Model $roleModel */
        $roleModel = Utils::getRoleModel();

        $permissions = collect($crudPermissions)
            ->map(fn (string $name) => $permissionModel::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]))
            ->all();

        $superAdmin = $roleModel::firstOrCreate([
            'name' => CanonicalRoles::SUPER_ADMIN,
            'guard_name' => 'web',
        ]);

        $superAdmin->givePermissionTo($permissions);

        // Super admin must hold EVERY permission in the system, including those
        // registered by other seeders (Forms, CRM, tickets, schedule, etc.).
        // define_via_gate is false, so there is no gate bypass — the role only
        // sees what it is explicitly granted. Grant whatever exists right now so
        // no resource is ever hidden from a super admin. (Run this seeder LAST,
        // after every other permission-creating seeder.)
        $superAdmin->givePermissionTo($permissionModel::all());

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Shield Seeding Completed.');
    }

    /**
     * @return list<string>
     */
    protected function canonicalCrudPermissions(): array
    {
        return [
            'ViewAny:Role', 'View:Role', 'Create:Role', 'Update:Role', 'Delete:Role', 'DeleteAny:Role', 'Restore:Role', 'ForceDelete:Role', 'ForceDeleteAny:Role', 'RestoreAny:Role', 'Replicate:Role', 'Reorder:Role',
            'ViewAny:Department', 'View:Department', 'Create:Department', 'Update:Department', 'Delete:Department', 'DeleteAny:Department', 'Restore:Department', 'ForceDelete:Department', 'ForceDeleteAny:Department', 'RestoreAny:Department', 'Replicate:Department', 'Reorder:Department',
            'ViewAny:Region', 'View:Region', 'Create:Region', 'Update:Region', 'Delete:Region', 'DeleteAny:Region', 'Restore:Region', 'ForceDelete:Region', 'ForceDeleteAny:Region', 'RestoreAny:Region', 'Replicate:Region', 'Reorder:Region',
            'ViewAny:User', 'View:User', 'Create:User', 'Update:User', 'Delete:User', 'DeleteAny:User', 'Restore:User', 'ForceDelete:User', 'ForceDeleteAny:User', 'RestoreAny:User', 'Replicate:User', 'Reorder:User',
            'ViewAny:Equipment', 'View:Equipment', 'Create:Equipment', 'Update:Equipment', 'Delete:Equipment', 'DeleteAny:Equipment', 'Restore:Equipment', 'ForceDelete:Equipment', 'ForceDeleteAny:Equipment', 'RestoreAny:Equipment', 'Replicate:Equipment', 'Reorder:Equipment',
            'ViewAny:AedDevice', 'View:AedDevice', 'Create:AedDevice', 'Update:AedDevice', 'Delete:AedDevice', 'DeleteAny:AedDevice', 'Restore:AedDevice', 'ForceDelete:AedDevice', 'ForceDeleteAny:AedDevice', 'RestoreAny:AedDevice', 'Replicate:AedDevice', 'Reorder:AedDevice',
            'ViewAny:AedAudit', 'View:AedAudit', 'Create:AedAudit', 'Update:AedAudit', 'Delete:AedAudit', 'DeleteAny:AedAudit', 'Restore:AedAudit', 'ForceDelete:AedAudit', 'ForceDeleteAny:AedAudit', 'RestoreAny:AedAudit', 'Replicate:AedAudit', 'Reorder:AedAudit',
            'ViewAny:AedConsumable', 'View:AedConsumable', 'Create:AedConsumable', 'Update:AedConsumable', 'Delete:AedConsumable', 'DeleteAny:AedConsumable',
            'ViewAny:KitInstance', 'View:KitInstance', 'Create:KitInstance', 'Update:KitInstance', 'Delete:KitInstance', 'DeleteAny:KitInstance', 'Restore:KitInstance', 'ForceDelete:KitInstance', 'ForceDeleteAny:KitInstance', 'RestoreAny:KitInstance', 'Replicate:KitInstance', 'Reorder:KitInstance',
            'ViewAny:KitAudit', 'View:KitAudit', 'Create:KitAudit', 'Update:KitAudit', 'Delete:KitAudit', 'DeleteAny:KitAudit', 'Restore:KitAudit', 'ForceDelete:KitAudit', 'ForceDeleteAny:KitAudit', 'RestoreAny:KitAudit', 'Replicate:KitAudit', 'Reorder:KitAudit',
            'ViewAny:KitAuditItem', 'View:KitAuditItem', 'Create:KitAuditItem', 'Update:KitAuditItem', 'Delete:KitAuditItem', 'DeleteAny:KitAuditItem',
            'ViewAny:Task', 'View:Task', 'Create:Task', 'Update:Task', 'Delete:Task', 'DeleteAny:Task', 'Restore:Task', 'ForceDelete:Task', 'ForceDeleteAny:Task', 'RestoreAny:Task', 'Replicate:Task', 'Reorder:Task',
            'ViewAny:Timesheet', 'View:Timesheet', 'Create:Timesheet', 'Update:Timesheet', 'Delete:Timesheet', 'DeleteAny:Timesheet', 'Restore:Timesheet', 'ForceDelete:Timesheet', 'ForceDeleteAny:Timesheet', 'RestoreAny:Timesheet', 'Replicate:Timesheet', 'Reorder:Timesheet',
            'ViewAny:Audit', 'View:Audit', 'Create:Audit', 'Update:Audit', 'Delete:Audit', 'DeleteAny:Audit', 'Restore:Audit', 'ForceDelete:Audit', 'ForceDeleteAny:Audit', 'RestoreAny:Audit', 'Replicate:Audit', 'Reorder:Audit',
            'ViewAny:Schedule', 'View:Schedule', 'Create:Schedule', 'Update:Schedule', 'Delete:Schedule', 'DeleteAny:Schedule', 'Restore:Schedule', 'ForceDelete:Schedule', 'ForceDeleteAny:Schedule', 'RestoreAny:Schedule', 'Replicate:Schedule', 'Reorder:Schedule',
            'ViewAny:Pipeline', 'View:Pipeline', 'Create:Pipeline', 'Update:Pipeline', 'Delete:Pipeline', 'DeleteAny:Pipeline', 'Restore:Pipeline', 'ForceDelete:Pipeline', 'ForceDeleteAny:Pipeline', 'RestoreAny:Pipeline', 'Replicate:Pipeline', 'Reorder:Pipeline',
            'ViewAny:Contact', 'View:Contact', 'Create:Contact', 'Update:Contact', 'Delete:Contact', 'DeleteAny:Contact', 'Restore:Contact', 'ForceDelete:Contact', 'ForceDeleteAny:Contact', 'RestoreAny:Contact', 'Replicate:Contact', 'Reorder:Contact',
            'ViewAny:CustomerLocation', 'View:CustomerLocation', 'Create:CustomerLocation', 'Update:CustomerLocation', 'Delete:CustomerLocation', 'DeleteAny:CustomerLocation', 'Restore:CustomerLocation', 'ForceDelete:CustomerLocation', 'ForceDeleteAny:CustomerLocation', 'RestoreAny:CustomerLocation', 'Replicate:CustomerLocation', 'Reorder:CustomerLocation',
            'ViewAny:Deal', 'View:Deal', 'Create:Deal', 'Update:Deal', 'Delete:Deal', 'DeleteAny:Deal', 'Restore:Deal', 'ForceDelete:Deal', 'ForceDeleteAny:Deal', 'RestoreAny:Deal', 'Replicate:Deal', 'Reorder:Deal',
            'ViewAny:CrmActivity', 'View:CrmActivity', 'Create:CrmActivity', 'Update:CrmActivity', 'Delete:CrmActivity', 'DeleteAny:CrmActivity', 'Restore:CrmActivity', 'ForceDelete:CrmActivity', 'ForceDeleteAny:CrmActivity', 'RestoreAny:CrmActivity', 'Replicate:CrmActivity', 'Reorder:CrmActivity',
            'ViewAny:Ticket', 'View:Ticket', 'Create:Ticket', 'Update:Ticket', 'Delete:Ticket', 'DeleteAny:Ticket', 'Restore:Ticket', 'ForceDelete:Ticket', 'ForceDeleteAny:Ticket', 'RestoreAny:Ticket', 'Replicate:Ticket', 'Reorder:Ticket',
            'ViewAny:TicketCategory', 'View:TicketCategory', 'Create:TicketCategory', 'Update:TicketCategory', 'Delete:TicketCategory', 'DeleteAny:TicketCategory', 'Restore:TicketCategory', 'ForceDelete:TicketCategory', 'ForceDeleteAny:TicketCategory', 'RestoreAny:TicketCategory', 'Replicate:TicketCategory', 'Reorder:TicketCategory',
            'ViewAny:TicketReply', 'View:TicketReply', 'Create:TicketReply', 'Update:TicketReply', 'Delete:TicketReply', 'DeleteAny:TicketReply', 'Restore:TicketReply', 'ForceDelete:TicketReply', 'ForceDeleteAny:TicketReply', 'RestoreAny:TicketReply', 'Replicate:TicketReply', 'Reorder:TicketReply',
            'ViewAny:TicketAttachment', 'View:TicketAttachment', 'Create:TicketAttachment', 'Update:TicketAttachment', 'Delete:TicketAttachment', 'DeleteAny:TicketAttachment', 'Restore:TicketAttachment', 'ForceDelete:TicketAttachment', 'ForceDeleteAny:TicketAttachment', 'RestoreAny:TicketAttachment', 'Replicate:TicketAttachment', 'Reorder:TicketAttachment',
            // HR / Candidate portal resources (Recruitment, Onboarding, lookups).
            'ViewAny:CandidateHr', 'View:CandidateHr', 'Create:CandidateHr', 'Update:CandidateHr', 'Delete:CandidateHr', 'DeleteAny:CandidateHr', 'Restore:CandidateHr', 'ForceDelete:CandidateHr', 'ForceDeleteAny:CandidateHr', 'RestoreAny:CandidateHr', 'Replicate:CandidateHr', 'Reorder:CandidateHr',
            'ViewAny:CandidatePositionHr', 'View:CandidatePositionHr', 'Create:CandidatePositionHr', 'Update:CandidatePositionHr', 'Delete:CandidatePositionHr', 'DeleteAny:CandidatePositionHr', 'Restore:CandidatePositionHr', 'ForceDelete:CandidatePositionHr', 'ForceDeleteAny:CandidatePositionHr', 'RestoreAny:CandidatePositionHr', 'Replicate:CandidatePositionHr', 'Reorder:CandidatePositionHr',
            'ViewAny:CandidateSourceHr', 'View:CandidateSourceHr', 'Create:CandidateSourceHr', 'Update:CandidateSourceHr', 'Delete:CandidateSourceHr', 'DeleteAny:CandidateSourceHr', 'Restore:CandidateSourceHr', 'ForceDelete:CandidateSourceHr', 'ForceDeleteAny:CandidateSourceHr', 'RestoreAny:CandidateSourceHr', 'Replicate:CandidateSourceHr', 'Reorder:CandidateSourceHr',
            'ViewAny:CandidateTypeHr', 'View:CandidateTypeHr', 'Create:CandidateTypeHr', 'Update:CandidateTypeHr', 'Delete:CandidateTypeHr', 'DeleteAny:CandidateTypeHr', 'Restore:CandidateTypeHr', 'ForceDelete:CandidateTypeHr', 'ForceDeleteAny:CandidateTypeHr', 'RestoreAny:CandidateTypeHr', 'Replicate:CandidateTypeHr', 'Reorder:CandidateTypeHr',
            'ViewAny:OnboardingStepHr', 'View:OnboardingStepHr', 'Create:OnboardingStepHr', 'Update:OnboardingStepHr', 'Delete:OnboardingStepHr', 'DeleteAny:OnboardingStepHr', 'Restore:OnboardingStepHr', 'ForceDelete:OnboardingStepHr', 'ForceDeleteAny:OnboardingStepHr', 'RestoreAny:OnboardingStepHr', 'Replicate:OnboardingStepHr', 'Reorder:OnboardingStepHr',
            'ViewAny:PolicyHr', 'View:PolicyHr', 'Create:PolicyHr', 'Update:PolicyHr', 'Delete:PolicyHr', 'DeleteAny:PolicyHr', 'Restore:PolicyHr', 'ForceDelete:PolicyHr', 'ForceDeleteAny:PolicyHr', 'RestoreAny:PolicyHr', 'Replicate:PolicyHr', 'Reorder:PolicyHr',

            'View:MyProfilePage', 'View:SettingsCluster',
            'View:GeneralSettings', 'View:AppearanceSettings', 'View:IntegrationsSettings',
            'View:AedDashboard', 'View:FakDashboard', 'View:FakReplacementsQueue',
            'View:MainMultiWidget', 'View:DashboardTab', 'View:AedDashboardTab', 'View:FakDashboardTab', 'View:WarehouseDashboardTab',
            'View:MyTasksWidget', 'View:MyDealsWidget', 'View:RecentActivitiesWidget', 'View:DealsPipelineWidget',
            'View:AedStatsWidget', 'View:AedManufacturerChartWidget', 'View:AedUpcomingTestsWidget', 'View:AedRecentTestsWidget',
            'View:FakStatsWidget', 'View:FakKitTypeChartWidget', 'View:FakUpcomingAuditsWidget', 'View:FakRecentAuditsWidget',
            'View:WarehouseStatsWidget',
            'View:SalesDashboard', 'View:TrainingDashboard', 'View:WarehouseDashboard', 'View:AedConsumablesQueue', 'View:AedTestedQueue',
        ];
    }
}
