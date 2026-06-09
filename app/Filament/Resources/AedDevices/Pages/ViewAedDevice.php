<?php

namespace App\Filament\Resources\AedDevices\Pages;

use App\Filament\Resources\AedDevices\AedDeviceResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAedDevice extends ViewRecord
{
    protected static string $resource = AedDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
