<?php

namespace App\Filament\Resources\Schedules\Pages;

use App\Filament\Concerns\RedirectsToList;
use App\Filament\Resources\Schedules\ScheduleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSchedule extends CreateRecord
{
    use RedirectsToList;

    protected static string $resource = ScheduleResource::class;
}
