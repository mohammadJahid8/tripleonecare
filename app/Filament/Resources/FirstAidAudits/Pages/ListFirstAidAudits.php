<?php

namespace App\Filament\Resources\FirstAidAudits\Pages;

use App\Filament\Resources\FirstAidAudits\FirstAidAuditResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFirstAidAudits extends ListRecords
{
    protected static string $resource = FirstAidAuditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
