<?php

namespace Tests\Feature\Filament;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\KitInstances\Pages\CreateKitInstance;
use App\Filament\Resources\KitInstances\Pages\EditKitInstance;
use App\Filament\Resources\KitInstances\Pages\ListKitInstances;
use App\Filament\Resources\KitInstances\Pages\ViewKitInstance;
use App\Models\CustomerLocation;
use App\Models\KitInstance;
use App\Models\KitType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KitInstanceResourceTest extends TestCase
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

    public function test_super_admin_can_render_list_create_view_and_edit_pages(): void
    {
        $instance = KitInstance::factory()->create();

        Livewire::test(ListKitInstances::class)->assertSuccessful();
        Livewire::test(CreateKitInstance::class)->assertSuccessful();
        Livewire::test(EditKitInstance::class, ['record' => $instance->id])->assertSuccessful();
        Livewire::test(ViewKitInstance::class, ['record' => $instance->id])->assertSuccessful();
    }

    public function test_can_create_a_kit_instance(): void
    {
        $kitType = KitType::factory()->create();
        $location = CustomerLocation::factory()->create();

        Livewire::test(CreateKitInstance::class)
            ->fillForm([
                'kit_type_id' => $kitType->id,
                'contact_id' => $location->contact_id,
                'customer_location_id' => $location->id,
                'serial' => 'KIT-9999',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('kit_instances', [
            'kit_type_id' => $kitType->id,
            'customer_location_id' => $location->id,
            'serial' => 'KIT-9999',
        ]);
    }
}
