<?php

namespace App\Filament\Resources\KitInstances\Pages;

use App\Filament\Resources\KitInstances\KitInstanceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKitInstances extends ListRecords
{
    protected static string $resource = KitInstanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
