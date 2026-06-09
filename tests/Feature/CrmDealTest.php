<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Enums\DealStatus;
use App\Filament\Resources\Deals\DealResource;
use App\Filament\Resources\Deals\Pages\CreateDeal;
use App\Filament\Resources\Deals\Pages\KanbanDeals;
use App\Filament\Resources\Deals\Pages\ListDeals;
use App\Models\Contact;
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

class CrmDealTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected Pipeline $pipeline;

    protected PipelineStage $newStage;

    protected PipelineStage $wonStage;

    protected PipelineStage $lostStage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class, FormsPermissionSeeder::class, DefaultPipelineSeeder::class]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $this->pipeline = Pipeline::query()->where('slug', 'sales')->firstOrFail();
        $this->newStage = $this->pipeline->stages()->where('name', 'New')->firstOrFail();
        $this->wonStage = $this->pipeline->stages()->where('is_won', true)->firstOrFail();
        $this->lostStage = $this->pipeline->stages()->where('is_lost', true)->firstOrFail();
    }

    public function test_super_admin_can_create_deal(): void
    {
        $this->actingAs($this->superAdmin);

        $contact = Contact::factory()->create();

        Livewire::test(CreateDeal::class)
            ->fillForm([
                'name' => 'Q3 first-aid training',
                'contact_id' => $contact->id,
                'pipeline_id' => $this->pipeline->id,
                'stage_id' => $this->newStage->id,
                'value' => 75000,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('deals', [
            'name' => 'Q3 first-aid training',
            'contact_id' => $contact->id,
            'status' => DealStatus::Open->value,
        ]);
    }

    public function test_moving_deal_to_won_stage_flips_status_to_won(): void
    {
        $contact = Contact::factory()->create();
        $deal = Deal::factory()->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->newStage->id,
        ]);

        $this->assertSame(DealStatus::Open, $deal->status);

        $deal->update(['stage_id' => $this->wonStage->id]);

        $this->assertSame(DealStatus::Won, $deal->fresh()->status);
    }

    public function test_moving_deal_to_lost_stage_flips_status_to_lost(): void
    {
        $contact = Contact::factory()->create();
        $deal = Deal::factory()->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->newStage->id,
        ]);

        $deal->update(['stage_id' => $this->lostStage->id]);

        $this->assertSame(DealStatus::Lost, $deal->fresh()->status);
    }

    public function test_moving_back_to_in_progress_stage_reopens_deal(): void
    {
        $contact = Contact::factory()->create();
        $deal = Deal::factory()->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->wonStage->id,
        ]);

        $this->assertSame(DealStatus::Won, $deal->fresh()->status);

        $deal->update(['stage_id' => $this->newStage->id]);

        $this->assertSame(DealStatus::Open, $deal->fresh()->status);
    }

    public function test_super_admin_sees_all_deals_in_table(): void
    {
        $this->actingAs($this->superAdmin);

        $contact = Contact::factory()->create();
        $deals = Deal::factory()->count(3)->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->newStage->id,
        ]);

        Livewire::test(ListDeals::class)
            ->assertCanSeeTableRecords($deals);
    }

    public function test_sales_user_only_sees_own_deals(): void
    {
        $sales = User::factory()->create();
        $sales->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $other = User::factory()->create();
        $other->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $contact = Contact::factory()->create();

        $mine = Deal::factory()->count(2)->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->newStage->id,
            'owner_id' => $sales->id,
        ]);

        $theirs = Deal::factory()->count(3)->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->newStage->id,
            'owner_id' => $other->id,
        ]);

        $this->actingAs($sales);

        Livewire::test(ListDeals::class)
            ->assertCanSeeTableRecords($mine)
            ->assertCanNotSeeTableRecords($theirs);
    }

    public function test_pipeline_tabs_scope_query_to_selected_pipeline(): void
    {
        $this->actingAs($this->superAdmin);

        $other = Pipeline::factory()->create(['slug' => 'renewals']);
        $otherStage = PipelineStage::factory()->create(['pipeline_id' => $other->id]);

        $contact = Contact::factory()->create();

        $sales = Deal::factory()->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->newStage->id,
        ]);

        $renewal = Deal::factory()->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $other->id,
            'stage_id' => $otherStage->id,
        ]);

        Livewire::test(ListDeals::class, ['activeTab' => 'sales'])
            ->set('activeTab', 'sales')
            ->assertCanSeeTableRecords([$sales])
            ->assertCanNotSeeTableRecords([$renewal]);
    }

    public function test_overdue_filter_only_shows_open_past_deals(): void
    {
        $this->actingAs($this->superAdmin);

        $contact = Contact::factory()->create();

        $overdue = Deal::factory()->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->newStage->id,
            'expected_close_at' => now()->subDays(5),
        ]);

        $future = Deal::factory()->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->newStage->id,
            'expected_close_at' => now()->addDays(10),
        ]);

        $closedPast = Deal::factory()->create([
            'contact_id' => $contact->id,
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->wonStage->id,
            'expected_close_at' => now()->subDays(5),
        ]);

        Livewire::test(ListDeals::class)
            ->filterTable('overdue')
            ->assertCanSeeTableRecords([$overdue])
            ->assertCanNotSeeTableRecords([$future, $closedPast]);
    }

    public function test_kanban_page_renders(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(KanbanDeals::class)
            ->assertSuccessful();
    }

    public function test_resource_url_resolves_for_index_and_kanban(): void
    {
        $this->actingAs($this->superAdmin);

        $this->assertStringContainsString('/deals', DealResource::getUrl('index'));
        $this->assertStringContainsString('/deals/kanban', DealResource::getUrl('kanban'));
    }
}
