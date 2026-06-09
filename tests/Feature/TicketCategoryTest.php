<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\TicketCategories\Pages\CreateTicketCategory;
use App\Filament\Resources\TicketCategories\Pages\EditTicketCategory;
use App\Filament\Resources\TicketCategories\Pages\ListTicketCategories;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use Database\Seeders\DefaultTicketCategoriesSeeder;
use Database\Seeders\FormsPermissionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TicketCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class, FormsPermissionSeeder::class, DefaultTicketCategoriesSeeder::class]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);
        $this->actingAs($this->superAdmin);
    }

    public function test_default_seeder_creates_five_categories(): void
    {
        $this->assertSame(5, TicketCategory::query()->count());
        $this->assertNotNull(TicketCategory::query()->where('slug', 'it')->value('default_due_hours'));
    }

    public function test_list_page_renders(): void
    {
        Livewire::test(ListTicketCategories::class)->assertSuccessful();
    }

    public function test_can_create_category(): void
    {
        Livewire::test(CreateTicketCategory::class)
            ->fillForm([
                'name' => 'Compliance',
                'slug' => 'compliance',
                'color' => '#abcdef',
                'default_due_hours' => 24,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('ticket_categories', [
            'slug' => 'compliance',
            'default_due_hours' => 24,
        ]);
    }

    public function test_default_assignee_select_lists_active_users_only(): void
    {
        $active = User::factory()->create(['is_active' => true]);
        $inactive = User::factory()->create(['is_active' => false]);

        $component = Livewire::test(CreateTicketCategory::class);
        $options = $component->instance()->form->getComponent('default_assignee_id')->getOptions();

        $this->assertArrayHasKey($active->id, $options);
        $this->assertArrayNotHasKey($inactive->id, $options);
    }

    public function test_cannot_delete_category_with_tickets(): void
    {
        $category = TicketCategory::factory()->create();
        Ticket::factory()->create(['category_id' => $category->id, 'requester_id' => $this->superAdmin->id]);

        $this->assertFalse($this->superAdmin->can('delete', $category));
    }

    public function test_can_delete_empty_category(): void
    {
        $category = TicketCategory::factory()->create();

        Livewire::test(EditTicketCategory::class, ['record' => $category->getRouteKey()])
            ->callAction(TestAction::make('delete'))
            ->assertSuccessful();

        $this->assertDatabaseMissing('ticket_categories', ['id' => $category->id]);
    }

    public function test_employee_role_can_view_but_not_create(): void
    {
        $employee = User::factory()->create();
        $employee->assignRole(CanonicalRoles::OFFICE_ADMIN);
        $this->actingAs($employee);

        $this->assertTrue($employee->can('viewAny', TicketCategory::class));
        $this->assertFalse($employee->can('create', TicketCategory::class));
    }
}
