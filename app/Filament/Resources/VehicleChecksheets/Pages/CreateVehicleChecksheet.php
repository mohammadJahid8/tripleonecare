<?php

namespace App\Filament\Resources\VehicleChecksheets\Pages;

use App\Filament\Resources\VehicleChecksheets\VehicleChecksheetResource;
use App\Models\VehicleChecksheet;
use App\Services\PdfReportService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Log;

class CreateVehicleChecksheet extends CreateRecord
{
    protected static string $resource = VehicleChecksheetResource::class;

    /**
     * Email accounts a copy of every newly-submitted checksheet with PDF attachment.
     * Edits do NOT re-send (one notification per submission).
     */
    protected function afterCreate(): void
    {
        /** @var VehicleChecksheet $record */
        $record = $this->record;
        $record->loadMissing(['vehicle', 'user']);

        try {
            $pdf = app(PdfReportService::class)->render(
                view: 'pdf.vehicle-checksheet',
                data: ['record' => $record],
            );

            $rego = $record->vehicle?->registration ?? 'unknown';
            $date = $record->checked_at?->format('d M Y') ?? 'unknown date';

            report_mail(
                'accounts',
                subject: "Vehicle checksheet — {$rego} on {$date}",
                view: 'mail.vehicle.checksheet-submitted',
                data: ['record' => $record],
                pdfBytes: $pdf,
                pdfFilename: "vehicle-checksheet-{$record->id}.pdf",
            );
        } catch (\Throwable $e) {
            Log::warning('Vehicle checksheet accounts email failed', [
                'checksheet_id' => $record->id,
                'vehicle_id' => $record->vehicle_id,
                'recipient_key' => 'accounts',
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            Notification::make()
                ->title('Saved, but accounts email could not be sent')
                ->body($e->getMessage())
                ->warning()
                ->send();
        }
    }
}
