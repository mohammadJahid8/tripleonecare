<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TimesheetCsvReport extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $csv,
        public string $filename,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Timesheet CSV export',
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: '<p>Please find the requested timesheet export attached.</p>',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn (): string => $this->csv, $this->filename)
                ->withMime('text/csv'),
        ];
    }
}
