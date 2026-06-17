<?php

namespace App\Filament\Resources\AedAudits\Pages;

use App\Filament\Resources\AedAudits\AedAuditResource;
use App\Models\AedAudit;
use App\Support\AedAuditPhotos;
use App\Support\AedConsumableSync;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAedAudit extends EditRecord
{
    protected static string $resource = AedAuditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return AedAuditPhotos::persist($data);
    }

    /**
     * Keep the warehouse consumables queue in sync with edits to the battery/pads
     * fields. The warehouse email is intentionally NOT re-sent on edit.
     */
    protected function afterSave(): void
    {
        /** @var AedAudit $audit */
        $audit = $this->record;

        AedConsumableSync::fromAudit($audit);
    }
}
