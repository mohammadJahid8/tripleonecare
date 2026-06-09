<?php

namespace App\Mail;

use App\Models\VehicleChecksheet;
use App\Services\FormPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VehicleChecksheetReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public VehicleChecksheet $record) {}

    public function envelope(): Envelope
    {
        $rego = $this->record->vehicle?->registration ?? 'unknown';
        $date = $this->record->checked_at?->format('d M Y') ?? 'unknown date';

        return new Envelope(
            subject: "Vehicle Checksheet — {$rego} ({$date})",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.vehicle-checksheet-report',
            with: ['record' => $this->record],
        );
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        $pdf = app(FormPdfService::class);

        return [
            Attachment::fromData(fn () => $pdf->vehicleChecksheet($this->record), $pdf->vehicleChecksheetFilename($this->record))
                ->withMime('application/pdf'),
        ];
    }
}
