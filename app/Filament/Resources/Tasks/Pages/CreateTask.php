<?php

namespace App\Filament\Resources\Tasks\Pages;

use App\Filament\Concerns\RedirectsToList;
use App\Filament\Resources\Tasks\TaskResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTask extends CreateRecord
{
    use RedirectsToList;

    protected static string $resource = TaskResource::class;
}
