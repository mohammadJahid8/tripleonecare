<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\Audits\AuditResource;
use App\Filament\Resources\Audits\Pages\ListAudits;
use App\Filament\Resources\Audits\Pages\ViewAudit;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OwenIt\Auditing\Models\Audit;
use Tests\TestCase;

class AuditViewerTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        // Must be set BEFORE any Auditable model boots, otherwise the
        // owen-it observer never attaches and audits silently do nothing.
        config(['audit.console' => true]);

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $this->actingAs($this->superAdmin);
    }

    public function test_audit_resource_disallows_creation(): void
    {
        $this->assertFalse(AuditResource::canCreate());
    }

    public function test_list_page_shows_audit_records(): void
    {
        $target = User::factory()->create(['name' => 'Original Name']);
        $target->update(['name' => 'New Name']);

        $audits = Audit::query()->where('auditable_id', $target->id)->get();
        $this->assertGreaterThanOrEqual(2, $audits->count());

        Livewire::test(ListAudits::class)
            ->assertCanSeeTableRecords($audits);
    }

    public function test_list_filters_by_event(): void
    {
        $target = User::factory()->create(['name' => 'Filter Target']);
        $target->update(['name' => 'Filter Target Updated']);

        $createdAudit = Audit::query()->where('auditable_id', $target->id)->where('event', 'created')->first();
        $updatedAudit = Audit::query()->where('auditable_id', $target->id)->where('event', 'updated')->first();

        $this->assertNotNull($createdAudit);
        $this->assertNotNull($updatedAudit);

        Livewire::test(ListAudits::class)
            ->filterTable('event', ['updated'])
            ->assertCanSeeTableRecords([$updatedAudit])
            ->assertCanNotSeeTableRecords([$createdAudit]);
    }

    public function test_list_filters_by_user(): void
    {
        $other = User::factory()->create();

        $this->actingAs($other);
        $target = User::factory()->create(['name' => 'Action by Other']);

        $this->actingAs($this->superAdmin);
        $own = User::factory()->create(['name' => 'Action by Admin']);

        $otherAudit = Audit::query()->where('auditable_id', $target->id)->first();
        $ownAudit = Audit::query()->where('auditable_id', $own->id)->first();

        $this->assertNotNull($otherAudit);
        $this->assertNotNull($ownAudit);

        Livewire::test(ListAudits::class)
            ->filterTable('user_id', $other->id)
            ->assertCanSeeTableRecords([$otherAudit])
            ->assertCanNotSeeTableRecords([$ownAudit]);
    }

    public function test_view_page_renders_old_and_new_values(): void
    {
        $target = User::factory()->create(['name' => 'Before Edit']);
        $target->update(['name' => 'After Edit']);

        $updateAudit = Audit::query()
            ->where('auditable_id', $target->id)
            ->where('event', 'updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($updateAudit);
        $this->assertSame('Before Edit', $updateAudit->old_values['name']);
        $this->assertSame('After Edit', $updateAudit->new_values['name']);

        Livewire::test(ViewAudit::class, ['record' => $updateAudit->getKey()])
            ->assertSeeText('Before Edit')
            ->assertSeeText('After Edit');
    }
}
