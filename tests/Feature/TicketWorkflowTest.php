<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Enums\TicketStatus;
use App\Filament\Resources\Tickets\Pages\ViewTicket;
use App\Filament\Resources\Tickets\RelationManagers\RepliesRelationManager;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketReply;
use App\Models\User;
use Database\Seeders\DefaultTicketCategoriesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected TicketCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class, DefaultTicketCategoriesSeeder::class]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $this->category = TicketCategory::query()->where('slug', 'it')->firstOrFail();
    }

    public function test_assignee_reply_on_open_flips_status_to_in_progress(): void
    {
        $assignee = User::factory()->create();
        $assignee->assignRole(CanonicalRoles::REGIONAL_MANAGEMENT);

        $ticket = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => User::factory()->create()->id,
            'assignee_id' => $assignee->id,
            'status' => TicketStatus::Open,
        ]);

        TicketReply::factory()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $assignee->id,
            'is_internal' => false,
        ]);

        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);
    }

    public function test_requester_reply_on_awaiting_flips_back_to_in_progress(): void
    {
        $requester = User::factory()->create();
        $assignee = User::factory()->create();

        $ticket = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => $requester->id,
            'assignee_id' => $assignee->id,
            'status' => TicketStatus::AwaitingRequester,
        ]);

        TicketReply::factory()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $requester->id,
            'is_internal' => false,
        ]);

        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);
    }

    public function test_internal_reply_does_not_flip_status(): void
    {
        $assignee = User::factory()->create();

        $ticket = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => User::factory()->create()->id,
            'assignee_id' => $assignee->id,
            'status' => TicketStatus::Open,
        ]);

        TicketReply::factory()->internal()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $assignee->id,
        ]);

        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }

    public function test_marking_resolved_fills_resolved_at(): void
    {
        $this->actingAs($this->superAdmin);

        $ticket = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => $this->superAdmin->id,
            'status' => TicketStatus::Open,
        ]);

        Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction(TestAction::make('markResolved'));

        $fresh = $ticket->fresh();
        $this->assertSame(TicketStatus::Resolved, $fresh->status);
        $this->assertNotNull($fresh->resolved_at);
    }

    public function test_reopen_clears_resolved_and_closed_timestamps(): void
    {
        $this->actingAs($this->superAdmin);

        $ticket = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => $this->superAdmin->id,
            'status' => TicketStatus::Resolved,
            'resolved_at' => now()->subDay(),
        ]);

        Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction(TestAction::make('reopen'));

        $fresh = $ticket->fresh();
        $this->assertSame(TicketStatus::InProgress, $fresh->status);
        $this->assertNull($fresh->resolved_at);
        $this->assertNull($fresh->closed_at);
    }

    public function test_internal_replies_hidden_from_non_managers(): void
    {
        $employee = User::factory()->create();
        $employee->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $ticket = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => $employee->id,
        ]);

        $public = TicketReply::factory()->create(['ticket_id' => $ticket->id, 'user_id' => $employee->id, 'is_internal' => false]);
        $internal = TicketReply::factory()->internal()->create(['ticket_id' => $ticket->id, 'user_id' => $this->superAdmin->id]);

        $this->actingAs($employee);

        Livewire::test(RepliesRelationManager::class, [
            'ownerRecord' => $ticket,
            'pageClass' => ViewTicket::class,
        ])
            ->assertCanSeeTableRecords([$public])
            ->assertCanNotSeeTableRecords([$internal]);
    }

    public function test_managers_see_internal_replies(): void
    {
        $ticket = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => User::factory()->create()->id,
        ]);

        $internal = TicketReply::factory()->internal()->create(['ticket_id' => $ticket->id, 'user_id' => $this->superAdmin->id]);

        $this->actingAs($this->superAdmin);

        Livewire::test(RepliesRelationManager::class, [
            'ownerRecord' => $ticket,
            'pageClass' => ViewTicket::class,
        ])
            ->assertCanSeeTableRecords([$internal]);
    }
}
