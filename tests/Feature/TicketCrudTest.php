<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Filament\Resources\Tickets\Pages\CreateTicket;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use Database\Seeders\DefaultTicketCategoriesSeeder;
use Database\Seeders\FormsPermissionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TicketCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected TicketCategory $itCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class, FormsPermissionSeeder::class, DefaultTicketCategoriesSeeder::class]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $this->itCategory = TicketCategory::query()->where('slug', 'it')->firstOrFail();
    }

    public function test_create_assigns_requester_to_current_user(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(CreateTicket::class)
            ->fillForm([
                'subject' => 'Laptop slow',
                'body' => 'Boots take 5 minutes.',
                'category_id' => $this->itCategory->id,
                'priority' => TicketPriority::Normal->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('tickets', [
            'subject' => 'Laptop slow',
            'requester_id' => $this->superAdmin->id,
            'status' => TicketStatus::Open->value,
        ]);
    }

    public function test_create_applies_category_default_assignee_and_sla(): void
    {
        $tlOps = User::factory()->create();
        $tlOps->assignRole(CanonicalRoles::REGIONAL_MANAGEMENT);

        $category = TicketCategory::factory()
            ->withDefaultAssignee($tlOps->id)
            ->withSla(8)
            ->create();

        $this->actingAs($this->superAdmin);

        Livewire::test(CreateTicket::class)
            ->fillForm([
                'subject' => 'Door lock broken',
                'body' => 'Side door not closing.',
                'category_id' => $category->id,
                'priority' => TicketPriority::High->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $ticket = Ticket::query()->where('subject', 'Door lock broken')->firstOrFail();
        $this->assertSame($tlOps->id, $ticket->assignee_id);
        $this->assertNotNull($ticket->due_at);
        $this->assertEqualsWithDelta(now()->addHours(8)->timestamp, $ticket->due_at->timestamp, 60);
    }

    public function test_explicit_assignee_overrides_category_default(): void
    {
        $defaultUser = User::factory()->create();
        $explicitUser = User::factory()->create();

        $category = TicketCategory::factory()
            ->withDefaultAssignee($defaultUser->id)
            ->create();

        $this->actingAs($this->superAdmin);

        Livewire::test(CreateTicket::class)
            ->fillForm([
                'subject' => 'Has explicit assignee',
                'body' => 'body',
                'category_id' => $category->id,
                'priority' => TicketPriority::Normal->value,
                'assignee_id' => $explicitUser->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($explicitUser->id, Ticket::query()->latest('id')->first()->assignee_id);
    }

    public function test_super_admin_sees_all_tickets_in_all_tab(): void
    {
        $this->actingAs($this->superAdmin);

        $tickets = Ticket::factory()->count(3)->create([
            'category_id' => $this->itCategory->id,
            'requester_id' => User::factory()->create()->id,
        ]);

        Livewire::test(ListTickets::class)
            ->set('activeTab', 'all')
            ->assertCanSeeTableRecords($tickets);
    }

    public function test_employee_only_sees_own_or_assigned_tickets(): void
    {
        $employee = User::factory()->create();
        $employee->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $other = User::factory()->create();
        $other->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $mineRequester = Ticket::factory()->create([
            'category_id' => $this->itCategory->id,
            'requester_id' => $employee->id,
        ]);
        $mineAssigned = Ticket::factory()->create([
            'category_id' => $this->itCategory->id,
            'requester_id' => $other->id,
            'assignee_id' => $employee->id,
        ]);
        $hiddenFromMe = Ticket::factory()->create([
            'category_id' => $this->itCategory->id,
            'requester_id' => $other->id,
        ]);

        $this->actingAs($employee);

        Livewire::test(ListTickets::class)
            ->set('activeTab', 'my_requests')
            ->assertCanSeeTableRecords([$mineRequester])
            ->assertCanNotSeeTableRecords([$mineAssigned, $hiddenFromMe]);

        Livewire::test(ListTickets::class)
            ->set('activeTab', 'inbox')
            ->assertCanSeeTableRecords([$mineAssigned])
            ->assertCanNotSeeTableRecords([$mineRequester, $hiddenFromMe]);
    }

    public function test_employee_cannot_view_unrelated_ticket(): void
    {
        $employee = User::factory()->create();
        $employee->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $other = User::factory()->create();
        $ticket = Ticket::factory()->create([
            'category_id' => $this->itCategory->id,
            'requester_id' => $other->id,
        ]);

        $this->actingAs($employee);

        $this->assertFalse($employee->can('view', $ticket));
    }

    public function test_employee_cannot_delete_ticket(): void
    {
        $employee = User::factory()->create();
        $employee->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $ticket = Ticket::factory()->create([
            'category_id' => $this->itCategory->id,
            'requester_id' => $employee->id,
        ]);

        $this->actingAs($employee);

        $this->assertFalse($employee->can('delete', $ticket));
    }

    public function test_resource_url_resolves_for_index(): void
    {
        $this->actingAs($this->superAdmin);

        $this->assertStringContainsString('/tickets', TicketResource::getUrl('index'));
    }
}
