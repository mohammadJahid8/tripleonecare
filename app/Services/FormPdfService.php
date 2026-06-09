<?php

namespace App\Services;

use App\Models\AedTest;
use App\Models\FirstAidAudit;
use App\Models\VehicleChecksheet;
use Barryvdh\DomPDF\Facade\Pdf;

class FormPdfService
{
    public function aedTest(AedTest $record): string
    {
        $record->loadMissing(['contact', 'location', 'tester']);

        return Pdf::loadView('pdf.aed-test', ['record' => $record])
            ->setPaper('a4')
            ->output();
    }

    public function firstAidAudit(FirstAidAudit $record): string
    {
        $record->loadMissing(['contact', 'location', 'kitType', 'auditor']);

        return Pdf::loadView('pdf.first-aid-audit', ['record' => $record])
            ->setPaper('a4')
            ->output();
    }

    public function vehicleChecksheet(VehicleChecksheet $record): string
    {
        $record->loadMissing(['vehicle', 'user']);

        return Pdf::loadView('pdf.vehicle-checksheet', ['record' => $record])
            ->setPaper('a4')
            ->output();
    }

    public function aedTestFilename(AedTest $record): string
    {
        $date = $record->tested_at?->format('Ymd') ?? 'unknown';

        return "aed-test-{$date}-{$record->id}.pdf";
    }

    public function firstAidAuditFilename(FirstAidAudit $record): string
    {
        $date = $record->audited_at?->format('Ymd') ?? 'unknown';

        return "first-aid-audit-{$date}-{$record->id}.pdf";
    }

    public function vehicleChecksheetFilename(VehicleChecksheet $record): string
    {
        $date = $record->checked_at?->format('Ymd') ?? 'unknown';

        return "vehicle-checksheet-{$date}-{$record->id}.pdf";
    }
}
