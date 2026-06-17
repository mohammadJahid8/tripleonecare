<?php

namespace App\Filament\Support;

use App\Services\PdfReportService;
use Closure;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reusable "Download PDF" action for audit records (AED + FAK). Renders the
 * given PDF view on demand and streams it to the browser.
 */
class AuditPdfDownload
{
    /**
     * @param  Closure(mixed): array<string, mixed>  $data  resolves the view data from the record
     * @param  Closure(mixed): string  $filename  resolves the download filename from the record
     */
    public static function make(string $view, Closure $data, Closure $filename): Action
    {
        return Action::make('downloadPdf')
            ->label('Download PDF')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->action(function ($record) use ($view, $data, $filename): StreamedResponse {
                $pdf = app(PdfReportService::class)->render(view: $view, data: $data($record));

                return response()->streamDownload(
                    fn () => print ($pdf),
                    $filename($record),
                    ['Content-Type' => 'application/pdf'],
                );
            });
    }
}
