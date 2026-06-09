<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketReply;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketReplyPosted;
use App\Notifications\TicketStatusChanged;
use Database\Seeders\DefaultTicketCategoriesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TicketNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected TicketCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class, DefaultTicketCategoriesSeeder::class]);

        $this->category = TicketCategory::query()->where('slug', 'it')->firstOrFail();
    }

    public function test_assignment_on_create_notifies_assignee(): void
    {
        Notification::fake();

        $assignee = User::factory()->create();
        $requester = User::factory()->create();

        Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => $requester->id,
            'assignee_id' => $assignee->id,
        ]);

        Notification::assertSentTo($assignee, TicketAssigned::class);
        Notification::assertNotSentTo($requester, TicketAssigned::class);
    }

    public function test_changing_assignee_notifies_new_assignee(): void
    {
        $oldAssignee = User::factory()->create();
        $newAssignee = User::factory()->create();

        $ticket = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => User::factory()->create()->id,
            'assignee_id' => $oldAssignee->id,
        ]);

        Notification::fake();

        $ticket->update(['assignee_id' => $newAssignee->id]);

        Notification::assertSentTo($newAssignee, TicketAssigned::class);
        Notification::assertNotSentTo($oldAssignee, TicketAssigned::class);
    }

    public function test_public_reply_notifies_other_parties_not_author(): void
    {
        $assignee = User::factory()->create();
        $requester = User::factory()->create();

        $ticket = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => $requester->id,
            'assignee_id' => $assignee->id,
        ]);

        Notification::fake();

        TicketReply::factory()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $assignee->id,
            'is_internal' => false,
        ]);

        Notification::assertSentTo($requester, TicketReplyPosted::class);
        Notification::assertNotSentTo($assignee, TicketReplyPosted::class);
    }

    public function test_internal_note_only_notifies_assignee(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);
        $assignee = User::factory()->create();
        $requester = User::factory()->create();

        $ticket = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => $requester->id,
            'assignee_id' => $assignee->id,
        ]);

        Notification::fake();

        TicketReply::factory()->internal()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $superAdmin->id,
        ]);

        Notification::assertSentTo($assignee, TicketReplyPosted::class);
        Notification::assertNotSentTo($requester, TicketReplyPosted::class);
        Notification::assertNotSentTo($superAdmin, TicketReplyPosted::class);
    }

    public function test_resolution_notifies_requester(): void
    {
        $requester = User::factory()->create();
        $assignee = User::factory()->create();

        $ticket = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => $requester->id,
            'assignee_id' => $assignee->id,
            'status' => TicketStatus::InProgress,
        ]);

        Notification::fake();

        $ticket->update(['status' => TicketStatus::Resolved]);

        Notification::assertSentTo($requester, TicketStatusChanged::class);
        Notification::assertNotSentTo($assignee, TicketStatusChanged::class);
    }

    public function test_auto_close_command_closes_old_resolved_tickets(): void
    {
        $stale = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => User::factory()->create()->id,
            'status' => TicketStatus::Resolved,
            'resolved_at' => now()->subDays(10),
        ]);

        $fresh = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => User::factory()->create()->id,
            'status' => TicketStatus::Resolved,
            'resolved_at' => now()->subDays(2),
        ]);

        $this->artisan('tickets:auto-close')->assertSuccessful();

        $this->assertSame(TicketStatus::Closed, $stale->fresh()->status);
        $this->assertNotNull($stale->fresh()->closed_at);
        $this->assertSame(TicketStatus::Resolved, $fresh->fresh()->status);
    }

    public function test_auto_close_respects_days_option(): void
    {
        $ticket = Ticket::factory()->create([
            'category_id' => $this->category->id,
            'requester_id' => User::factory()->create()->id,
            'status' => TicketStatus::Resolved,
            'resolved_at' => now()->subDays(3),
        ]);

        $this->artisan('tickets:auto-close', ['--days' => 2])->assertSuccessful();

        $this->assertSame(TicketStatus::Closed, $ticket->fresh()->status);
    }
}
