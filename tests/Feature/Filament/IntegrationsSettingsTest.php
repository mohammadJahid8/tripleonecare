<?php

namespace Tests\Feature\Filament;

use App\Authorization\CanonicalRoles;
use App\Filament\Clusters\Settings\Pages\IntegrationsSettings;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Livewire\Livewire;
use Tests\TestCase;

class IntegrationsSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_super_admin_can_render_the_page(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(CanonicalRoles::SUPER_ADMIN);
        $this->actingAs($admin);

        Livewire::test(IntegrationsSettings::class)->assertOk();
    }

    public function test_non_super_admin_cannot_access(): void
    {
        $user = User::factory()->create();
        $user->assignRole(CanonicalRoles::OFFICE_ADMIN);
        $this->actingAs($user);

        $this->assertFalse(IntegrationsSettings::canAccess());
    }

    public function test_save_encrypts_the_api_key(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(CanonicalRoles::SUPER_ADMIN);
        $this->actingAs($admin);

        Livewire::test(IntegrationsSettings::class)
            ->fillForm(['google_distance_api_key' => 'fake-key-us20'])
            ->call('save');

        $stored = Setting::get('google_distance_api_key');
        $this->assertNotSame('fake-key-us20', $stored, 'Stored value should be encrypted, not plaintext.');
        $this->assertSame('fake-key-us20', Crypt::decryptString($stored));
    }

    public function test_clearing_the_field_nulls_the_setting(): void
    {
        Setting::set('google_distance_api_key', Crypt::encryptString('existing-us20'));

        $admin = User::factory()->create();
        $admin->assignRole(CanonicalRoles::SUPER_ADMIN);
        $this->actingAs($admin);

        Livewire::test(IntegrationsSettings::class)
            ->fillForm(['google_distance_api_key' => null])
            ->call('save');

        $this->assertNull(Setting::get('google_distance_api_key'));
    }

    public function test_mount_decrypts_existing_key_for_display(): void
    {
        Setting::set('google_distance_api_key', Crypt::encryptString('plaintext-test-us20'));

        $admin = User::factory()->create();
        $admin->assignRole(CanonicalRoles::SUPER_ADMIN);
        $this->actingAs($admin);

        Livewire::test(IntegrationsSettings::class)
            ->assertSet('data.google_distance_api_key', 'plaintext-test-us20');
    }
}
