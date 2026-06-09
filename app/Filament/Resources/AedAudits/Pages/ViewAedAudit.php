<?php

namespace App\Filament\Resources\AedAudits\Pages;

use App\Filament\Resources\AedAudits\AedAuditResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAedAudit extends ViewRecord
{
    protected static string $resource = AedAuditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
