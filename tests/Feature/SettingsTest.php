<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Filament\Clusters\Settings\Pages\AppearanceSettings;
use App\Filament\Clusters\Settings\Pages\GeneralSettings;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);

        $admin = User::factory()->create();
        $admin->assignRole(CanonicalRoles::SUPER_ADMIN);
        $this->actingAs($admin);
    }

    public function test_general_settings_page_renders(): void
    {
        Livewire::test(GeneralSettings::class)
            ->assertSuccessful()
            ->assertFormSet([
                'site_name' => 'Triple One Care',
                'site_description' => 'Employee Portal',
            ]);
    }

    public function test_general_settings_save_persists_values(): void
    {
        Livewire::test(GeneralSettings::class)
            ->fillForm([
                'site_name' => 'Triple One Care HQ',
                'site_description' => 'Internal Portal',
            ])
            ->call('save')
            ->assertNotified();

        $this->assertSame('Triple One Care HQ', Setting::get('site_name'));
        $this->assertSame('Internal Portal', Setting::get('site_description'));
        $this->assertDatabaseHas('settings', [
            'key' => 'site_name',
            'value' => 'Triple One Care HQ',
            'group' => 'general',
        ]);
    }

    public function test_appearance_settings_page_renders_with_brand_defaults(): void
    {
        Livewire::test(AppearanceSettings::class)
            ->assertSuccessful()
            ->assertFormSet([
                'primary_color' => '#2A2769',
                'secondary_color' => '#F9C81D',
                'font_family' => 'Inter',
            ]);
    }

    public function test_appearance_settings_save_persists_values(): void
    {
        Livewire::test(AppearanceSettings::class)
            ->fillForm([
                'primary_color' => '#123456',
                'secondary_color' => '#abcdef',
                'background_color_light' => '#ffffff',
                'background_color_dark' => '#111111',
                'font_family' => 'Poppins',
            ])
            ->call('save')
            ->assertNotified();

        $this->assertSame('#123456', Setting::get('primary_color'));
        $this->assertSame('#abcdef', Setting::get('secondary_color'));
        $this->assertSame('#ffffff', Setting::get('background_color_light'));
        $this->assertSame('#111111', Setting::get('background_color_dark'));
        $this->assertSame('Poppins', Setting::get('font_family'));
    }

    public function test_setting_get_returns_default_when_missing(): void
    {
        $this->assertSame('fallback', Setting::get('nonexistent_key', 'fallback'));
    }

    public function test_setting_set_clears_cached_value(): void
    {
        Setting::set('site_name', 'First');
        $this->assertSame('First', Setting::get('site_name'));

        Setting::set('site_name', 'Second');
        $this->assertSame('Second', Setting::get('site_name'));
    }
}
