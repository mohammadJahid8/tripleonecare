<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Enums\ContactSource;
use App\Filament\Resources\Contacts\ContactResource;
use App\Filament\Resources\Contacts\Pages\CreateContact;
use App\Filament\Resources\Contacts\Pages\ListContacts;
use App\Filament\Resources\Contacts\Pages\ViewContact;
use App\Filament\Resources\Contacts\RelationManagers\ActivitiesRelationManager;
use App\Models\Contact;
use App\Models\CrmActivity;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\User;
use Database\Seeders\DefaultPipelineSeeder;
use Database\Seeders\FormsPermissionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CrmContactTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class, FormsPermissionSeeder::class, DefaultPipelineSeeder::class]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);
    }

    public function test_super_admin_can_create_contact(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(CreateContact::class)
            ->fillForm([
                'name' => 'Sarah Sales-Lead',
                'company' => 'Acme',
                'email' => 'sarah@acme.test',
                'phone' => '+27 21 555 0101',
                'source' => ContactSource::Referral->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('contacts', [
            'name' => 'Sarah Sales-Lead',
            'email' => 'sarah@acme.test',
        ]);
    }

    public function test_super_admin_sees_all_contacts(): void
    {
        $this->actingAs($this->superAdmin);

        $contacts = Contact::factory()->count(3)->create();

        Livewire::test(ListContacts::class)
            ->assertCanSeeTableRecords($contacts);
    }

    public function test_sales_user_only_sees_owned_contacts(): void
    {
        $sales = User::factory()->create();
        $sales->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $other = User::factory()->create();
        $other->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $mine = Contact::factory()->count(2)->create(['owner_id' => $sales->id]);
        $theirs = Contact::factory()->count(3)->create(['owner_id' => $other->id]);

        $this->actingAs($sales);

        Livewire::test(ListContacts::class)
            ->assertCanSeeTableRecords($mine)
            ->assertCanNotSeeTableRecords($theirs);
    }

    public function test_my_contacts_filter_scopes_to_current_user(): void
    {
        $this->actingAs($this->superAdmin);

        $mine = Contact::factory()->count(2)->create(['owner_id' => $this->superAdmin->id]);
        $other = Contact::factory()->count(2)->create();

        Livewire::test(ListContacts::class)
            ->filterTable('mine')
            ->assertCanSeeTableRecords($mine)
            ->assertCanNotSeeTableRecords($other);
    }

    public function test_with_open_deals_filter_excludes_contacts_without_deals(): void
    {
        $this->actingAs($this->superAdmin);

        $pipeline = Pipeline::default();
        $stage = $pipeline->stages()->where('is_won', false)->where('is_lost', false)->first();

        $withDeal = Contact::factory()->create();
        Deal::factory()->create([
            'contact_id' => $withDeal->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage->id,
        ]);

        $withoutDeal = Contact::factory()->create();

        Livewire::test(ListContacts::class)
            ->filterTable('with_open_deals')
            ->assertCanSeeTableRecords([$withDeal])
            ->assertCanNotSeeTableRecords([$withoutDeal]);
    }

    public function test_activities_relation_manager_renders(): void
    {
        $this->actingAs($this->superAdmin);

        $contact = Contact::factory()->create();
        $activity = CrmActivity::factory()->forContact($contact)->create();

        Livewire::test(ActivitiesRelationManager::class, [
            'ownerRecord' => $contact,
            'pageClass' => ViewContact::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$activity]);
    }

    public function test_activity_can_be_logged_against_contact_polymorphically(): void
    {
        $contact = Contact::factory()->create();

        $activity = $contact->activities()->create([
            'type' => 'call',
            'title' => 'Intro call',
            'body' => 'Discussed first-aid training needs.',
            'occurred_at' => now(),
            'user_id' => $this->superAdmin->id,
        ]);

        $this->assertDatabaseHas('crm_activities', [
            'id' => $activity->id,
            'subject_type' => Contact::class,
            'subject_id' => $contact->id,
            'title' => 'Intro call',
        ]);
    }

    public function test_activity_timeline_orders_newest_first(): void
    {
        $contact = Contact::factory()->create();

        $old = CrmActivity::factory()
            ->forContact($contact)
            ->create(['occurred_at' => now()->subDays(7), 'title' => 'Old']);
        $new = CrmActivity::factory()
            ->forContact($contact)
            ->create(['occurred_at' => now(), 'title' => 'Newest']);

        $list = $contact->activities()->get();

        $this->assertSame($new->id, $list->first()->id);
        $this->assertSame($old->id, $list->last()->id);
    }

    public function test_resource_url_resolves_for_contacts_index(): void
    {
        $this->actingAs($this->superAdmin);

        $this->assertStringContainsString('/contacts', ContactResource::getUrl('index'));
    }

    public function test_companies_scope_only_returns_company_type_contacts(): void
    {
        Contact::factory()->count(3)->create();
        $companies = Contact::factory()->company()->count(2)->create();

        $result = Contact::query()->companies()->get();

        $this->assertCount(2, $result);
        $this->assertSame(
            $companies->pluck('id')->sort()->values()->all(),
            $result->pluck('id')->sort()->values()->all(),
        );
    }
}
