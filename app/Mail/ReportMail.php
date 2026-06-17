<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReportMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $mailSubject,
        public string $mailView,
        public array $data = [],
        public ?string $pdfBytes = null,
        public ?string $pdfFilename = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        // Rendered as markdown so the `<x-mail::message>` components resolve their
        // `mail::` namespace (plain `view:` leaves "No hint path defined for [mail]").
        return new Content(
            markdown: $this->mailView,
            with: $this->data,
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if ($this->pdfBytes === null) {
            return [];
        }

        return [
            Attachment::fromData(fn () => $this->pdfBytes, $this->pdfFilename ?? 'report.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
