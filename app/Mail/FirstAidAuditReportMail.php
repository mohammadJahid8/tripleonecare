<?php

namespace App\Mail;

use App\Models\FirstAidAudit;
use App\Services\FormPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FirstAidAuditReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public FirstAidAudit $record) {}

    public function envelope(): Envelope
    {
        $customer = $this->record->contact?->name ?? 'unknown customer';
        $date = $this->record->audited_at?->format('d M Y') ?? 'unknown date';

        return new Envelope(
            subject: "First Aid Audit report — {$customer} ({$date})",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.first-aid-audit-report',
            with: ['record' => $this->record],
        );
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        $pdf = app(FormPdfService::class);

        return [
            Attachment::fromData(fn () => $pdf->firstAidAudit($this->record), $pdf->firstAidAuditFilename($this->record))
                ->withMime('application/pdf'),
        ];
    }
}
