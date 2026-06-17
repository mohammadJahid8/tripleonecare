<?php

namespace App\Filament\Resources\KitAudits\Pages;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\KitAudits\KitAuditResource;
use App\Models\CustomerLocation;
use App\Models\KitAudit;
use App\Models\KitInstance;
use App\Services\PdfReportService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateKitAudit extends CreateRecord
{
    protected static string $resource = KitAuditResource::class;

    // Save the audit and its items atomically — a failed item write must not
    // leave a half-saved audit behind (e.g. a missing column on the items table).
    protected ?bool $hasDatabaseTransactions = true;

    /**
     * Pull inline kit_* fields out of the form, firstOrCreate the KitInstance,
     * then drop in the resulting kit_instance_id so the audit row persists.
     *
     * Dedup key: (kit_type_id + customer_location_id + serial-if-given).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // The auditor is the logged-in user; only admins may attribute it to
        // someone else (the selector is hidden for everyone else).
        $isSiteAdmin = auth()->user()?->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::MANAGEMENT]) ?? false;

        if (! $isSiteAdmin) {
            $data['auditor_user_id'] = auth()->id();
        }

        $kitTypeId = $data['kit_type_id'] ?? null;
        $locationId = $data['kit_customer_location_id'] ?? null;

        if (! $kitTypeId || ! $locationId) {
            return $data;
        }

        $location = CustomerLocation::query()->find($locationId);

        $matchAttributes = [
            'kit_type_id' => $kitTypeId,
            'customer_location_id' => $locationId,
        ];

        if (! empty($data['kit_serial'])) {
            $matchAttributes['serial'] = $data['kit_serial'];
        }

        $instance = KitInstance::firstOrCreate(
            $matchAttributes,
            [
                'name' => $data['kit_name'] ?? null,
                'contact_id' => $location?->contact_id,
                'region_id' => $location?->region_id,
            ],
        );

        $data['kit_instance_id'] = $instance->id;

        unset(
            $data['kit_type_id'],
            $data['kit_name'],
            $data['kit_serial'],
            $data['kit_contact_id'],
            $data['kit_customer_location_id'],
        );

        return $data;
    }

    /**
     * Notify warehouse with PDF only when items require warehouse replacement.
     * Edits do NOT re-send (operators may edit to fix typos — one notification per audit).
     */
    protected function afterCreate(): void
    {
        /** @var KitAudit $audit */
        $audit = $this->record;

        $audit->loadMissing(['items', 'kitInstance.kitType', 'kitInstance.customerLocation', 'auditor']);

        $warehouseItems = $audit->items->where('action', 'requires_warehouse_replacement');

        if ($warehouseItems->isEmpty()) {
            return;
        }

        $instance = $audit->kitInstance;
        $kitTypeName = $instance?->kitType?->name ?? 'Unknown kit';
        $locationName = $instance?->customerLocation?->name ?? 'Unknown location';

        try {
            $pdf = app(PdfReportService::class)->render(
                view: 'pdf.fak.audit',
                data: ['audit' => $audit, 'instance' => $instance],
            );

            report_mail(
                'warehouse',
                subject: "FAK audit submitted — {$kitTypeName} at {$locationName}",
                view: 'mail.fak.audit-submitted',
                data: [
                    'audit' => $audit,
                    'instance' => $instance,
                    'warehouseItems' => $warehouseItems->values(),
                ],
                pdfBytes: $pdf,
                pdfFilename: "fak-audit-{$audit->id}.pdf",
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
