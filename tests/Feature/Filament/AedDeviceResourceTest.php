<?php

namespace Tests\Feature\Filament;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\AedDevices\Pages\CreateAedDevice;
use App\Filament\Resources\AedDevices\Pages\EditAedDevice;
use App\Filament\Resources\AedDevices\Pages\ListAedDevices;
use App\Filament\Resources\AedDevices\Pages\ViewAedDevice;
use App\Models\AedDevice;
use App\Models\CustomerLocation;
use App\Models\Region;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AedDeviceResourceTest extends TestCase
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

    public function test_super_admin_can_render_list_create_edit_and_view_pages(): void
    {
        $device = AedDevice::factory()->create();

        Livewire::test(ListAedDevices::class)->assertSuccessful();
        Livewire::test(CreateAedDevice::class)->assertSuccessful();
        Livewire::test(EditAedDevice::class, ['record' => $device->id])->assertSuccessful();
        Livewire::test(ViewAedDevice::class, ['record' => $device->id])->assertSuccessful();
    }

    public function test_creating_a_device_persists_with_region_inferred_from_location(): void
    {
        $region = Region::factory()->create();
        $location = CustomerLocation::factory()->create(['region_id' => $region->id]);

        Livewire::test(CreateAedDevice::class)
            ->fillForm([
                'manufacturer' => 'HeartSine',
                'model' => 'AED-PAD-500',
                'serial' => 'AED-TEST-001',
                'contact_id' => $location->contact_id,
                'customer_location_id' => $location->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $device = AedDevice::query()->where('serial', 'AED-TEST-001')->first();
        $this->assertNotNull($device);
        $this->assertSame($region->id, $device->region_id);
    }
}
