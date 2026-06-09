<?php

namespace App\Filament\Resources\KitAudits\Pages;

use App\Filament\Resources\KitAudits\KitAuditResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewKitAudit extends ViewRecord
{
    protected static string $resource = KitAuditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
