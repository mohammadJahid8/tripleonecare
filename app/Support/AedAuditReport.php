<?php

namespace App\Support;

use App\Models\AedAudit;
use App\Services\PdfReportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Renders the AED audit PDF certificate. Used both for the warehouse email
 * attachment (on create) and the on-demand "Download PDF" action.
 */
class AedAuditReport
{
    public static function bytes(AedAudit $audit): string
    {
        $audit->loadMissing(['device.customerLocation', 'device.region', 'auditor', 'completedBy']);

        return app(PdfReportService::class)->render(
            view: 'pdf.aed.audit',
            data: ['audit' => $audit, 'device' => $audit->device],
        );
    }

    public static function filename(AedAudit $audit): string
    {
        $serial = $audit->device?->serial ?: $audit->id;

        return 'aed-audit-'.$serial.'.pdf';
    }

    public static function download(AedAudit $audit): StreamedResponse
    {
        $bytes = self::bytes($audit);

        return response()->streamDownload(
            function () use ($bytes): void {
                echo $bytes;
            },
            self::filename($audit),
            ['Content-Type' => 'application/pdf'],
        );
    }
}
