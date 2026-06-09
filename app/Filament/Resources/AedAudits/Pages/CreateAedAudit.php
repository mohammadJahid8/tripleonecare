<?php

namespace App\Filament\Resources\AedAudits\Pages;

use App\Filament\Resources\AedAudits\AedAuditResource;
use App\Models\AedAudit;
use App\Models\AedDevice;
use App\Models\CustomerLocation;
use App\Services\PdfReportService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateAedAudit extends CreateRecord
{
    protected static string $resource = AedAuditResource::class;

    /**
     * Pull inline device_* fields out of the form, firstOrCreate the AedDevice
     * by serial, then drop in the resulting aed_device_id so the audit row
     * persists normally.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $serial = $data['device_serial'] ?? null;
        $locationId = $data['device_customer_location_id'] ?? null;

        if (! $serial || ! $locationId) {
            return $data;
        }

        $location = CustomerLocation::query()->find($locationId);

        $device = AedDevice::firstOrCreate(
            ['serial' => $serial],
            [
                'manufacturer' => $data['device_manufacturer'] ?? null,
                'model' => $data['device_model'] ?? null,
                'manufactured_year' => $data['device_manufactured_year'] ?? null,
                'contact_id' => $location?->contact_id,
                'customer_location_id' => $locationId,
                'region_id' => $location?->region_id,
            ],
        );

        $data['aed_device_id'] = $device->id;

        unset(
            $data['device_manufacturer'],
            $data['device_model'],
            $data['device_serial'],
            $data['device_manufactured_year'],
            $data['device_contact_id'],
            $data['device_customer_location_id'],
        );

        return $data;
    }

    /**
     * Notify warehouse of every newly-submitted audit with PDF attachment.
     * Edits do NOT re-send (operators may edit to fix typos — one notification per audit).
     */
    protected function afterCreate(): void
    {
        /** @var AedAudit $audit */
        $audit = $this->record;
        $device = $audit->device;

        if ($device === null) {
            return;
        }

        try {
            $pdf = app(PdfReportService::class)->render(
                view: 'pdf.aed.audit',
                data: ['audit' => $audit, 'device' => $device],
            );

            report_mail(
                'warehouse',
                subject: "AED audit submitted — {$device->serial}",
                view: 'mail.aed.audit-submitted',
                data: ['audit' => $audit, 'device' => $device],
                pdfBytes: $pdf,
                pdfFilename: "aed-audit-{$audit->id}.pdf",
            );
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Audit saved, but warehouse email could not be sent')
                ->body($e->getMessage())
                ->warning()
                ->send();
        }
    }
}
