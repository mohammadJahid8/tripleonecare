<?php

namespace App\Filament\Resources\KitAudits\Pages;

use App\Filament\Resources\KitAudits\KitAuditResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditKitAudit extends EditRecord
{
    protected static string $resource = KitAuditResource::class;

    // Save the audit and its items atomically — a failed item write must not
    // leave a half-saved audit behind.
    protected ?bool $hasDatabaseTransactions = true;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
