<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Models\Region;
use App\Models\Schedule;
use App\Models\User;
use App\Services\Schedules\ScheduleCsvImporter;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);
    }

    private function writeCsv(string $contents): string
    {
        $path = sys_get_temp_dir().'/schedules-test-'.uniqid().'.csv';
        file_put_contents($path, $contents);

        return $path;
    }

    public function test_parses_valid_csv_into_rows(): void
    {
        $instructor = User::factory()->create(['email' => 'jane@example.com']);
        $instructor->assignRole(CanonicalRoles::TRAINER);

        Region::factory()->create(['name' => 'Western Cape']);

        $csv = $this->writeCsv(<<<'CSV'
instructor_email,region_name,title,starts_at,ends_at,location,notes
jane@example.com,Western Cape,CPR,2026-06-01 09:00,2026-06-01 12:00,HQ,Quarterly
CSV);

        $rows = (new ScheduleCsvImporter)->parse($csv);

        $this->assertCount(1, $rows);
        $this->assertTrue($rows[0]->isValid());
        $this->assertSame('CPR', $rows[0]->title);
        $this->assertSame($instructor->id, $rows[0]->instructorId);
    }

    public function test_flags_unknown_instructor_email(): void
    {
        Region::factory()->create(['name' => 'Gauteng']);

        $csv = $this->writeCsv(<<<'CSV'
instructor_email,region_name,title,starts_at,ends_at,location,notes
ghost@example.com,Gauteng,Course,2026-06-01 09:00,2026-06-01 12:00,,
CSV);

        $rows = (new ScheduleCsvImporter)->parse($csv);

        $this->assertFalse($rows[0]->isValid());
        $this->assertStringContainsString("'ghost@example.com'", implode(' ', $rows[0]->errors));
    }

    public function test_flags_user_without_instructors_role(): void
    {
        $user = User::factory()->create(['email' => 'sales@example.com']);
        $user->assignRole(CanonicalRoles::OFFICE_ADMIN);

        Region::factory()->create(['name' => 'Gauteng']);

        $csv = $this->writeCsv(<<<'CSV'
instructor_email,region_name,title,starts_at,ends_at,location,notes
sales@example.com,Gauteng,Course,2026-06-01 09:00,2026-06-01 12:00,,
CSV);

        $rows = (new ScheduleCsvImporter)->parse($csv);

        $this->assertFalse($rows[0]->isValid());
    }

    public function test_flags_unknown_region(): void
    {
        $instructor = User::factory()->create(['email' => 'jane@example.com']);
        $instructor->assignRole(CanonicalRoles::TRAINER);

        $csv = $this->writeCsv(<<<'CSV'
instructor_email,region_name,title,starts_at,ends_at,location,notes
jane@example.com,Atlantis,Course,2026-06-01 09:00,2026-06-01 12:00,,
CSV);

        $rows = (new ScheduleCsvImporter)->parse($csv);

        $this->assertFalse($rows[0]->isValid());
        $this->assertStringContainsString("'Atlantis'", implode(' ', $rows[0]->errors));
    }

    public function test_flags_starts_after_ends(): void
    {
        $instructor = User::factory()->create(['email' => 'jane@example.com']);
        $instructor->assignRole(CanonicalRoles::TRAINER);
        Region::factory()->create(['name' => 'Gauteng']);

        $csv = $this->writeCsv(<<<'CSV'
instructor_email,region_name,title,starts_at,ends_at,location,notes
jane@example.com,Gauteng,Course,2026-06-01 12:00,2026-06-01 09:00,,
CSV);

        $rows = (new ScheduleCsvImporter)->parse($csv);

        $this->assertFalse($rows[0]->isValid());
        $this->assertContains('starts_at must be before ends_at.', $rows[0]->errors);
    }

    public function test_flags_conflict_with_existing_schedule(): void
    {
        $instructor = User::factory()->create(['email' => 'jane@example.com']);
        $instructor->assignRole(CanonicalRoles::TRAINER);
        $region = Region::factory()->create(['name' => 'Gauteng']);

        Schedule::factory()->create([
            'instructor_id' => $instructor->id,
            'region_id' => $region->id,
            'starts_at' => '2026-06-01 09:00',
            'ends_at' => '2026-06-01 12:00',
        ]);

        $csv = $this->writeCsv(<<<'CSV'
instructor_email,region_name,title,starts_at,ends_at,location,notes
jane@example.com,Gauteng,Overlap,2026-06-01 11:00,2026-06-01 13:00,,
CSV);

        $rows = (new ScheduleCsvImporter)->parse($csv);

        $this->assertFalse($rows[0]->isValid());
        $this->assertStringContainsString('Conflict', implode(' ', $rows[0]->errors));
    }

    public function test_commit_creates_only_valid_rows(): void
    {
        $instructor = User::factory()->create(['email' => 'jane@example.com']);
        $instructor->assignRole(CanonicalRoles::TRAINER);
        Region::factory()->create(['name' => 'Gauteng']);

        $csv = $this->writeCsv(<<<'CSV'
instructor_email,region_name,title,starts_at,ends_at,location,notes
jane@example.com,Gauteng,Valid,2026-06-01 09:00,2026-06-01 12:00,,
unknown@example.com,Gauteng,Invalid,2026-06-02 09:00,2026-06-02 12:00,,
CSV);

        $importer = new ScheduleCsvImporter;
        $rows = $importer->parse($csv);
        $result = $importer->commit($rows);

        $this->assertSame(1, $result['created']);
        $this->assertSame(1, $result['skipped']);
        $this->assertDatabaseHas(Schedule::class, ['title' => 'Valid']);
        $this->assertDatabaseMissing(Schedule::class, ['title' => 'Invalid']);
    }

    public function test_missing_required_columns_short_circuits(): void
    {
        $csv = $this->writeCsv("title,location\nFoo,Bar\n");

        $rows = (new ScheduleCsvImporter)->parse($csv);

        $this->assertCount(1, $rows);
        $this->assertFalse($rows[0]->isValid());
        $this->assertStringContainsString('Missing required column', $rows[0]->errors[0]);
    }
}
