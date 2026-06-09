<?php

namespace App\Mail;

use App\Models\AedTest;
use App\Services\FormPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AedTestReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public AedTest $record) {}

    public function envelope(): Envelope
    {
        $customer = $this->record->contact?->name ?? 'unknown customer';
        $date = $this->record->tested_at?->format('d M Y') ?? 'unknown date';

        return new Envelope(
            subject: "AED Test report — {$customer} ({$date})",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.aed-test-report',
            with: ['record' => $this->record],
        );
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        $pdf = app(FormPdfService::class);

        return [
            Attachment::fromData(fn () => $pdf->aedTest($this->record), $pdf->aedTestFilename($this->record))
                ->withMime('application/pdf'),
        ];
    }
}
