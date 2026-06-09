<?php

namespace App\Filament\Resources\Equipment\Pages;

use App\Filament\Concerns\RedirectsToList;
use App\Filament\Resources\Equipment\EquipmentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEquipment extends CreateRecord
{
    use RedirectsToList;

    protected static string $resource = EquipmentResource::class;
}
