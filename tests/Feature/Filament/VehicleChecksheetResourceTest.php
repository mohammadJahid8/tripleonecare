<?php

namespace Tests\Feature\Filament;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\VehicleChecksheets\Pages\CreateVehicleChecksheet;
use App\Mail\ReportMail;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\FormsPermissionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class VehicleChecksheetResourceTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class, FormsPermissionSeeder::class]);

        $superAdminRole = Role::where('name', CanonicalRoles::SUPER_ADMIN)->where('guard_name', 'web')->first();
        $superAdminRole?->givePermissionTo(Permission::where('guard_name', 'web')->get());
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $this->actingAs($this->superAdmin);
    }

    public function test_creating_checksheet_emails_accounts_with_pdf(): void
    {
        Mail::fake();

        $vehicle = Vehicle::factory()->create(['registration' => 'ABC123']);

        Livewire::test(CreateVehicleChecksheet::class)
            ->fillForm([
                'vehicle_id' => $vehicle->id,
                'user_id' => $this->superAdmin->id,
                'checked_at' => '2026-05-10',
                'odometer_km' => 12345,
                'notes' => 'All good',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Mail::assertSent(ReportMail::class, function (ReportMail $mail) {
            return $mail->hasTo(config('triplecare.notifications.accounts'))
                && str_contains($mail->mailSubject, 'ABC123')
                && $mail->pdfBytes !== null
                && str_starts_with($mail->pdfBytes, '%PDF');
        });
    }
}
