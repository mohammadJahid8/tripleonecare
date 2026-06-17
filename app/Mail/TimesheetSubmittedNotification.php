<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TimesheetSubmittedNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $submitterName,
        public string $managerName,
        public int $lineCount,
        public string $reviewUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Timesheet submitted for approval — {$this->submitterName}",
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.timesheet.submitted');
    }
}
