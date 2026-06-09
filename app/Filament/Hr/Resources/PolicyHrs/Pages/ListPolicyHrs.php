<?php

namespace App\Filament\Hr\Resources\PolicyHrs\Pages;

use App\Filament\Hr\Resources\PolicyHrs\PolicyHrResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPolicyHrs extends ListRecords
{
    protected static string $resource = PolicyHrResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
