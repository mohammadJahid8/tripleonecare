<?php

namespace App\Services\Schedules;

use Illuminate\Support\Carbon;

class ScheduleImportRow
{
    /** @var list<string> */
    public array $errors = [];

    public ?int $instructorId = null;

    public ?int $regionId = null;

    public ?Carbon $startsAt = null;

    public ?Carbon $endsAt = null;

    public function __construct(
        public int $line,
        public string $instructorEmail,
        public string $regionName,
        public string $title,
        public string $startsAtRaw,
        public string $endsAtRaw,
        public ?string $location,
        public ?string $notes,
    ) {}

    public function isValid(): bool
    {
        return $this->errors === [];
    }
}
