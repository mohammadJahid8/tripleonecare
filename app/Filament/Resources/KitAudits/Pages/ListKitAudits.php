<?php

namespace App\Filament\Resources\KitAudits\Pages;

use App\Filament\Resources\KitAudits\KitAuditResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKitAudits extends ListRecords
{
    protected static string $resource = KitAuditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
