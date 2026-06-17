<?php

namespace App\Filament\Resources\AedAudits\Pages;

use App\Filament\Resources\AedAudits\AedAuditResource;
use App\Support\AedAuditReport;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewAedAudit extends ViewRecord
{
    protected static string $resource = AedAuditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadPdf')
                ->label('Download PDF')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn (): mixed => AedAuditReport::download($this->getRecord())),
            EditAction::make(),
        ];
    }
}
