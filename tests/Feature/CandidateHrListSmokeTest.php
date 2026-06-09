<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Filament\Hr\Resources\CandidateHrs\Pages\ListCandidateHrs;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CandidateHrListSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);

        $admin = User::factory()->create();
        $admin->assignRole(CanonicalRoles::SUPER_ADMIN);
        $this->actingAs($admin);

        Filament::setCurrentPanel('hr');
    }

    public function test_list_page_renders_without_null_query(): void
    {
        Livewire::test(ListCandidateHrs::class)
            ->assertSuccessful();
    }

    public function test_list_page_renders_when_active_tab_is_set(): void
    {
        Livewire::test(ListCandidateHrs::class)
            ->set('activeTab', 'received_cv')
            ->assertSuccessful();
    }
}
