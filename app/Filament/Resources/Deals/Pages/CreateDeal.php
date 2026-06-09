<?php

namespace App\Filament\Resources\Deals\Pages;

use App\Filament\Concerns\RedirectsToList;
use App\Filament\Resources\Deals\DealResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDeal extends CreateRecord
{
    use RedirectsToList;

    protected static string $resource = DealResource::class;
}
