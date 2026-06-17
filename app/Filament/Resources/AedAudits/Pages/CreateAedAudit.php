<?php

namespace App\Filament\Resources\AedAudits\Pages;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\AedAudits\AedAuditResource;
use App\Models\AedAudit;
use App\Models\AedDevice;
use App\Models\CustomerLocation;
use App\Support\AedAuditPhotos;
use App\Support\AedAuditReport;
use App\Support\AedConsumableSync;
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
        $data = AedAuditPhotos::persist($data);

        // Audit Completed by / Technician = the logged-in user. Only admins may
        // attribute the audit to someone else (the fields are disabled for others;
        // enforce it server-side too).
        $isSiteAdmin = auth()->user()?->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::MANAGEMENT]) ?? false;

        if (! $isSiteAdmin) {
            $data['auditor_user_id'] = auth()->id();
            $data['completed_by_user_id'] = auth()->id();
        }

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
     * Feed battery/pads into the warehouse consumables queue, then notify warehouse
     * of the newly-submitted audit with a PDF attachment. Edits do NOT re-send the
     * email (operators may edit to fix typos — one notification per audit).
     */
    protected function afterCreate(): void
    {
        /** @var AedAudit $audit */
        $audit = $this->record;

        // Feed battery/pads into the warehouse replacement queue first — this only
        // needs aed_device_id, so it runs even if the device relation is hidden by
        // the region scope for the current user.
        AedConsumableSync::fromAudit($audit);
        $needsReplacement = AedConsumableSync::dueForReplacement($audit);

        if ($needsReplacement !== []) {
            $labels = implode(', ', array_map(fn (array $c): string => $c['label'], $needsReplacement));

            Notification::make()
                ->title('Replacement items queued for the warehouse')
                ->body("Expired or expiring within 30 days: {$labels}. Added to the AED replacement queue.")
                ->warning()
                ->send();
        }

        $device = $audit->device;

        if ($device === null) {
            return;
        }

        try {
            report_mail(
                'warehouse',
                subject: "AED audit submitted — {$device->serial}",
                view: 'mail.aed.audit-submitted',
                data: ['audit' => $audit, 'device' => $device, 'needsReplacement' => $needsReplacement],
                pdfBytes: AedAuditReport::bytes($audit),
                pdfFilename: AedAuditReport::filename($audit),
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
