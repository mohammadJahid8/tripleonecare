<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Enums\DealStatus;
use App\Filament\Resources\Deals\Pages\KanbanDeals;
use App\Filament\Widgets\DealsPipelineWidget;
use App\Filament\Widgets\MyDealsWidget;
use App\Filament\Widgets\RecentActivitiesWidget;
use App\Models\Contact;
use App\Models\CrmActivity;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\User;
use Database\Seeders\DefaultPipelineSeeder;
use Database\Seeders\FormsPermissionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CrmKanbanWidgetsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected Pipeline $pipeline;

    protected PipelineStage $newStage;

    protected PipelineStage $wonStage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class, FormsPermissionSeeder::class, DefaultPipelineSeeder::class]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $this->pipeline = Pipeline::query()->where('slug', 'sales')->firstOrFail();
        $this->newStage = $this->pipeline->stages()->where('name', 'New')->firstOrFail();
        $this->wonStage = $this->pipeline->stages()->where('is_won', true)->firstOrFail();
    }

    public function test_kanban_renders_columns_for_default_pipeline_only(): void
    {
        $this->actingAs($this->superAdmin);

        $other = Pipeline::factory()->create(['slug' => 'renewals']);
        $otherStage = PipelineStage::factory()->create(['pipeline_id' => $other->id, 'name' => 'OtherStageX']);

        $rendered = Livewire::test(KanbanDeals::class);

        $columns = $rendered->instance()->getKanbanColumns();
        $columnIds = array_map(fn ($c): string => $c->value, $columns);

        $this->assertContains((string) $this->newStage->id, $columnIds);
        $this->assertNotContains((string) $otherStage->id, $columnIds);
    }

    public function test_kanban_move_handler_updates_stage_and_status(): void
    {
        $this->actingAs($this->superAdmin);

        $contact = Contact::factory()->create();
        $deal = Deal::factory()->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->newStage->id,
        ]);

        $this->assertSame(DealStatus::Open, $deal->status);

        Livewire::test(KanbanDeals::class)
            ->call('moveRecord', $deal->id, (string) $this->wonStage->id, [(string) $deal->id]);

        $deal->refresh();
        $this->assertSame($this->wonStage->id, $deal->stage_id);
        $this->assertSame(DealStatus::Won, $deal->status);
    }

    public function test_deals_pipeline_widget_renders(): void
    {
        $this->actingAs($this->superAdmin);

        $contact = Contact::factory()->create();
        Deal::factory()->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->newStage->id,
            'value' => 50000,
        ]);

        Livewire::test(DealsPipelineWidget::class)->assertSuccessful();
    }

    public function test_my_deals_widget_only_shows_current_user_records(): void
    {
        $sales = User::factory()->create();
        $sales->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $contact = Contact::factory()->create();

        $mine = Deal::factory()->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->newStage->id,
            'owner_id' => $sales->id,
        ]);

        $other = Deal::factory()->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->newStage->id,
        ]);

        $this->actingAs($sales);

        Livewire::test(MyDealsWidget::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_recent_activities_widget_renders(): void
    {
        $this->actingAs($this->superAdmin);

        $contact = Contact::factory()->create();
        $activity = CrmActivity::factory()->forContact($contact)->create();

        Livewire::test(RecentActivitiesWidget::class)
            ->assertCanSeeTableRecords([$activity]);
    }
}
