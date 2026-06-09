<?php

namespace App\Filament\Resources\VehicleChecksheets\Pages;

use App\Filament\Resources\VehicleChecksheets\VehicleChecksheetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVehicleChecksheets extends ListRecords
{
    protected static string $resource = VehicleChecksheetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
