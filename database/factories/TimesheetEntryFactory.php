<?php

namespace Database\Factories;

use App\Enums\CostedTo;
use App\Models\Timesheet;
use App\Models\TimesheetEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimesheetEntry>
 */
class TimesheetEntryFactory extends Factory
{
    protected $model = TimesheetEntry::class;

    public function definition(): array
    {
        return [
            'timesheet_id' => Timesheet::factory(),
            'work_date' => now()->toDateString(),
            'costed_to' => CostedTo::Training,
            'course_id' => null,
            'region_id' => null,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'break_minutes' => 30,
            'comments' => null,
        ];
    }

    public function travel(): static
    {
        return $this->state(fn (): array => [
            'costed_to' => CostedTo::Travel,
            'start_time' => null,
            'end_time' => null,
            'break_minutes' => null,
        ]);
    }
}
