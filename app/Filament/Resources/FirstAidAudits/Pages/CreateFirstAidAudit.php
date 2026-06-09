<?php

namespace App\Filament\Resources\FirstAidAudits\Pages;

use App\Filament\Resources\FirstAidAudits\FirstAidAuditResource;
use App\Mail\FirstAidAuditReportMail;
use App\Models\FirstAidAudit;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Mail;

class CreateFirstAidAudit extends CreateRecord
{
    protected static string $resource = FirstAidAuditResource::class;

    protected function afterCreate(): void
    {
        /** @var FirstAidAudit $record */
        $record = $this->record;

        $warehouse = config('toc.warehouse_email');

        if ($warehouse) {
            try {
                Mail::to($warehouse)->send(new FirstAidAuditReportMail($record));
            } catch (\Throwable $e) {
                Notification::make()
                    ->title('Saved, but warehouse email could not be sent')
                    ->body($e->getMessage())
                    ->warning()
                    ->send();
            }
        }
    }
}
