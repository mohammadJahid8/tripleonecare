<?php

namespace Tests\Feature\Filament;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\Equipment\Pages\CreateEquipment;
use App\Filament\Resources\Equipment\Pages\EditEquipment;
use App\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Filament\Resources\Equipment\RelationManagers\AssignmentsRelationManager;
use App\Models\Equipment;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EquipmentResourceTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $this->actingAs($this->superAdmin);
    }

    public function test_admin_can_render_list_and_create_pages(): void
    {
        Livewire::test(ListEquipment::class)->assertSuccessful();
        Livewire::test(CreateEquipment::class)->assertSuccessful();
    }

    public function test_admin_can_edit_equipment(): void
    {
        $equipment = Equipment::factory()->create();

        Livewire::test(EditEquipment::class, ['record' => $equipment->id])->assertSuccessful();
    }

    public function test_assignments_relation_manager_renders(): void
    {
        $equipment = Equipment::factory()->create();

        Livewire::test(AssignmentsRelationManager::class, [
            'ownerRecord' => $equipment,
            'pageClass' => EditEquipment::class,
        ])->assertSuccessful();
    }
}
