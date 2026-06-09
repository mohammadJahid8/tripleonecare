<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\Pipelines\Pages\CreatePipeline;
use App\Filament\Resources\Pipelines\Pages\EditPipeline;
use App\Filament\Resources\Pipelines\Pages\ListPipelines;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\User;
use Database\Seeders\DefaultPipelineSeeder;
use Database\Seeders\FormsPermissionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CrmPipelineTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class, FormsPermissionSeeder::class, DefaultPipelineSeeder::class]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);
        $this->actingAs($this->superAdmin);
    }

    public function test_default_seeder_creates_sales_pipeline_with_seven_stages(): void
    {
        $pipeline = Pipeline::query()->where('slug', 'sales')->firstOrFail();

        $this->assertTrue($pipeline->is_default);
        $this->assertSame(7, $pipeline->stages()->count());
        $this->assertSame(1, $pipeline->stages()->where('is_won', true)->count());
        $this->assertSame(1, $pipeline->stages()->where('is_lost', true)->count());
    }

    public function test_setting_a_pipeline_default_unsets_others(): void
    {
        $other = Pipeline::factory()->create(['is_default' => false]);

        $other->update(['is_default' => true]);

        $this->assertTrue($other->fresh()->is_default);
        $this->assertSame(1, Pipeline::query()->where('is_default', true)->count());
    }

    public function test_pipeline_list_page_renders(): void
    {
        Livewire::test(ListPipelines::class)->assertSuccessful();
    }

    public function test_pipeline_create_requires_won_and_lost_stages(): void
    {
        Livewire::test(CreatePipeline::class)
            ->fillForm([
                'name' => 'Renewals',
                'slug' => 'renewals',
                'stages' => [
                    ['name' => 'Open', 'color' => '#000000', 'is_won' => false, 'is_lost' => false, 'sort' => 0],
                    ['name' => 'In progress', 'color' => '#000000', 'is_won' => false, 'is_lost' => false, 'sort' => 1],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors(['stages']);
    }

    public function test_pipeline_create_succeeds_with_won_and_lost_stages(): void
    {
        Livewire::test(CreatePipeline::class)
            ->fillForm([
                'name' => 'Renewals',
                'slug' => 'renewals',
                'stages' => [
                    ['name' => 'Open', 'color' => '#000000', 'is_won' => false, 'is_lost' => false, 'sort' => 0],
                    ['name' => 'Won', 'color' => '#10B981', 'is_won' => true, 'is_lost' => false, 'sort' => 1],
                    ['name' => 'Lost', 'color' => '#EF4444', 'is_won' => false, 'is_lost' => true, 'sort' => 2],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('pipelines', ['slug' => 'renewals']);
        $this->assertSame(3, Pipeline::query()->where('slug', 'renewals')->firstOrFail()->stages()->count());
    }

    public function test_cannot_delete_pipeline_with_deals(): void
    {
        $pipeline = Pipeline::factory()->create();
        $stage = PipelineStage::factory()->won()->create(['pipeline_id' => $pipeline->id]);
        $contact = Contact::factory()->create();
        Deal::factory()->create([
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage->id,
            'contact_id' => $contact->id,
        ]);

        $this->assertFalse($this->superAdmin->can('delete', $pipeline));
    }

    public function test_can_delete_empty_pipeline(): void
    {
        $pipeline = Pipeline::factory()->create();

        Livewire::test(EditPipeline::class, ['record' => $pipeline->getRouteKey()])
            ->callAction(TestAction::make('delete'))
            ->assertSuccessful();

        $this->assertSoftDeleted('pipelines', ['id' => $pipeline->id]);
    }

    public function test_sales_role_cannot_create_pipelines(): void
    {
        $sales = User::factory()->create();
        $sales->assignRole(CanonicalRoles::OFFICE_ADMIN);
        $this->actingAs($sales);

        $this->assertFalse($sales->can('create', Pipeline::class));
        $this->assertTrue($sales->can('viewAny', Pipeline::class));
    }
}
