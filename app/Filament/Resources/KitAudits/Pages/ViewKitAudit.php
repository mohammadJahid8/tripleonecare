<?php

namespace App\Filament\Resources\KitAudits\Pages;

use App\Filament\Resources\KitAudits\KitAuditResource;
use App\Filament\Support\AuditPdfDownload;
use App\Models\KitAudit;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewKitAudit extends ViewRecord
{
    protected static string $resource = KitAuditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            AuditPdfDownload::make(
                'pdf.fak.audit',
                fn (KitAudit $record): array => [
                    'audit' => $record->loadMissing('items', 'auditor', 'kitInstance.kitType', 'kitInstance.customerLocation.contact', 'kitInstance.region'),
                    'instance' => $record->kitInstance,
                ],
                fn (KitAudit $record): string => "fak-audit-{$record->id}.pdf",
            ),
        ];
    }
}
