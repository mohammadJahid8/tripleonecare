<?php

namespace App\Services\Schedules;

use App\Authorization\CanonicalRoles;
use App\Models\Region;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Carbon;
use League\Csv\Reader;
use Spatie\Permission\Models\Role;

/**
 * Predates the shared App\Services\CsvImport\CsvImportPipeline. Bespoke
 * two-phase parse/commit shape (with cross-row conflict detection) that
 * doesn't map cleanly to the generic Importer contract. Refactor when
 * touching for unrelated reasons.
 */
class ScheduleCsvImporter
{
    /** @var array<int, int> email => user_id, only Trainer role */
    private array $instructorIndex;

    /** @var array<string, int> name => region_id */
    private array $regionIndex;

    public const REQUIRED_HEADERS = ['instructor_email', 'region_name', 'title', 'starts_at', 'ends_at'];

    public function __construct()
    {
        $instructorRoleId = Role::query()->where('name', CanonicalRoles::TRAINER)->value('id');

        $this->instructorIndex = User::query()
            ->whereHas('roles', fn ($q) => $q->where('id', $instructorRoleId))
            ->pluck('id', 'email')
            ->all();

        $this->regionIndex = Region::query()->pluck('id', 'name')->all();
    }

    /**
     * @return list<ScheduleImportRow>
     */
    public function parse(string $absolutePath): array
    {
        $reader = Reader::createFromPath($absolutePath, 'r');
        $reader->setHeaderOffset(0);

        $headers = array_map('strtolower', $reader->getHeader());
        $missing = array_diff(self::REQUIRED_HEADERS, $headers);

        if ($missing !== []) {
            $row = new ScheduleImportRow(
                line: 1,
                instructorEmail: '',
                regionName: '',
                title: '',
                startsAtRaw: '',
                endsAtRaw: '',
                location: null,
                notes: null,
            );
            $row->errors[] = 'Missing required column(s): '.implode(', ', $missing);

            return [$row];
        }

        $rows = [];
        $line = 1;

        foreach ($reader->getRecords() as $record) {
            $line++;

            $row = new ScheduleImportRow(
                line: $line,
                instructorEmail: trim((string) ($record['instructor_email'] ?? '')),
                regionName: trim((string) ($record['region_name'] ?? '')),
                title: trim((string) ($record['title'] ?? '')),
                startsAtRaw: trim((string) ($record['starts_at'] ?? '')),
                endsAtRaw: trim((string) ($record['ends_at'] ?? '')),
                location: filled($record['location'] ?? null) ? trim((string) $record['location']) : null,
                notes: filled($record['notes'] ?? null) ? trim((string) $record['notes']) : null,
            );

            $this->validate($row);
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param  list<ScheduleImportRow>  $rows
     * @return array{created: int, skipped: int}
     */
    public function commit(array $rows): array
    {
        $created = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            if (! $row->isValid()) {
                $skipped++;

                continue;
            }

            Schedule::create([
                'title' => $row->title,
                'instructor_id' => $row->instructorId,
                'region_id' => $row->regionId,
                'starts_at' => $row->startsAt,
                'ends_at' => $row->endsAt,
                'location' => $row->location,
                'notes' => $row->notes,
                'cross_region_override' => false,
            ]);

            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    private function validate(ScheduleImportRow $row): void
    {
        if ($row->title === '') {
            $row->errors[] = 'Title is required.';
        }

        $row->instructorId = $this->instructorIndex[$row->instructorEmail] ?? null;
        if ($row->instructorId === null) {
            $row->errors[] = "Instructor with email '{$row->instructorEmail}' not found or does not have the Instructors role.";
        }

        $row->regionId = $this->regionIndex[$row->regionName] ?? null;
        if ($row->regionId === null) {
            $row->errors[] = "Region '{$row->regionName}' not found.";
        }

        try {
            $row->startsAt = Carbon::parse($row->startsAtRaw);
        } catch (\Throwable) {
            $row->errors[] = "Invalid starts_at value '{$row->startsAtRaw}'.";
        }

        try {
            $row->endsAt = Carbon::parse($row->endsAtRaw);
        } catch (\Throwable) {
            $row->errors[] = "Invalid ends_at value '{$row->endsAtRaw}'.";
        }

        if ($row->startsAt && $row->endsAt && $row->startsAt->gte($row->endsAt)) {
            $row->errors[] = 'starts_at must be before ends_at.';
        }

        if ($row->isValid() && $this->hasConflict($row)) {
            $row->errors[] = 'Conflict: instructor already has an overlapping schedule.';
        }
    }

    private function hasConflict(ScheduleImportRow $row): bool
    {
        return Schedule::query()
            ->conflicting(
                $row->instructorId,
                $row->startsAt->toDateTimeString(),
                $row->endsAt->toDateTimeString(),
            )
            ->exists();
    }
}
