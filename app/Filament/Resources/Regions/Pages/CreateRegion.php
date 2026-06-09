<?php

namespace App\Filament\Resources\Regions\Pages;

use App\Filament\Concerns\RedirectsToList;
use App\Filament\Resources\Regions\RegionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRegion extends CreateRecord
{
    use RedirectsToList;

    protected static string $resource = RegionResource::class;
}
