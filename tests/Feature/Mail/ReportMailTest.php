<?php

namespace Tests\Feature\Mail;

use App\Mail\ReportMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReportMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_renders_with_subject_view_and_data(): void
    {
        $mail = new ReportMail(
            mailSubject: 'AED audit completed',
            mailView: 'mail.test-fixture',
            data: ['device_serial' => 'AED-9001'],
        );

        $envelope = $mail->envelope();
        $content = $mail->content();

        $this->assertSame('AED audit completed', $envelope->subject);
        // Rendered as markdown so the mail:: components resolve (see ReportMail::content()).
        $this->assertSame('mail.test-fixture', $content->markdown);
        $this->assertSame(['device_serial' => 'AED-9001'], $content->with);
    }

    public function test_attaches_pdf_when_supplied(): void
    {
        $pdfBytes = '%PDF-1.4 fake-content';

        $mail = new ReportMail(
            mailSubject: 'AED audit',
            mailView: 'mail.test-fixture',
            data: [],
            pdfBytes: $pdfBytes,
            pdfFilename: 'aed-audit-9001.pdf',
        );

        $attachments = $mail->attachments();

        $this->assertCount(1, $attachments);
    }

    public function test_helper_resolves_recipient_from_config(): void
    {
        config()->set('triplecare.notifications.warehouse', 'wh-test@triplecare.co.nz');
        Mail::fake();

        report_mail('warehouse', subject: 'Test', view: 'mail.test-fixture', data: []);

        Mail::assertSent(ReportMail::class, function (ReportMail $mail): bool {
            return $mail->hasTo('wh-test@triplecare.co.nz');
        });
    }

    public function test_helper_throws_for_unknown_recipient_key(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        report_mail('nonexistent', subject: 'Test', view: 'mail.test-fixture', data: []);
    }
}
