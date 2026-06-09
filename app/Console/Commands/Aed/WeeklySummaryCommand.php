<?php

namespace App\Console\Commands\Aed;

use App\Models\AedAudit;
use App\Models\AedConsumable;
use App\Models\AedDevice;
use App\Services\PdfReportService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('aed:weekly-summary {--dry-run : Print summary instead of emailing}')]
#[Description('Email a weekly AED summary to the admin recipient.')]
class WeeklySummaryCommand extends Command
{
    public function handle(PdfReportService $pdf): int
    {
        $weekStart = Carbon::now()->startOfWeek()->subWeek();
        $weekEnd = $weekStart->copy()->endOfWeek();

        $summary = [
            'period_start' => $weekStart,
            'period_end' => $weekEnd,
            'total_devices' => AedDevice::count(),
            'audits_in_period' => AedAudit::whereBetween('audit_date', [$weekStart->toDateString(), $weekEnd->toDateString()])->count(),
            'audits_failed_in_period' => AedAudit::whereBetween('audit_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                ->where('joules_test_result', 'FAIL')
                ->count(),
            'devices_overdue' => AedDevice::whereDoesntHave('aedAudits', function ($q): void {
                $q->where('next_audit_date', '>=', Carbon::now()->toDateString());
            })->count(),
            'consumables_expiring_soon' => AedConsumable::current()
                ->where('expiry_date', '<=', Carbon::now()->addDays(30)->toDateString())
                ->count(),
        ];

        if ($this->option('dry-run')) {
            $this->info('Weekly AED summary (DRY RUN):');
            foreach ($summary as $k => $v) {
                $this->line("  {$k}: ".(is_object($v) ? $v->toDateString() : $v));
            }

            return self::SUCCESS;
        }

        $bytes = $pdf->render(view: 'pdf.aed.weekly-summary', data: $summary);

        report_mail(
            'admin',
            subject: 'AED weekly summary — '.$weekStart->format('d M Y').' to '.$weekEnd->format('d M Y'),
            view: 'mail.aed.weekly-summary',
            data: $summary,
            pdfBytes: $bytes,
            pdfFilename: 'aed-weekly-summary-'.$weekStart->format('Y-m-d').'.pdf',
        );

        $this->info('Sent.');

        return self::SUCCESS;
    }
}
