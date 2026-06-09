<?php

namespace App\Filament\Resources\KitInstances\Pages;

use App\Filament\Resources\KitInstances\KitInstanceResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewKitInstance extends ViewRecord
{
    protected static string $resource = KitInstanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
