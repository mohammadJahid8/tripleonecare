<?php

namespace App\Filament\Resources\AedDevices\Pages;

use App\Filament\Resources\AedDevices\AedDeviceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAedDevices extends ListRecords
{
    protected static string $resource = AedDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
