<?php

use App\Mail\ReportMail;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;

if (! function_exists('notification_email')) {
    /**
     * Resolve a notification email address, checking the Settings table first then config.
     *
     * Settings key convention: `email_{$recipientKey}` (e.g. `email_warehouse`).
     * Config fallback: `triplecare.notifications.{$recipientKey}`.
     */
    function notification_email(string $recipientKey): ?string
    {
        $stored = Setting::get("email_{$recipientKey}");

        if (is_string($stored) && $stored !== '') {
            return $stored;
        }

        $configured = config("triplecare.notifications.{$recipientKey}");

        return is_string($configured) && $configured !== '' ? $configured : null;
    }
}

if (! function_exists('report_mail')) {
    /**
     * Send a generic report email to a configured recipient key.
     *
     * @param  array<string, mixed>  $data
     */
    function report_mail(
        string $recipientKey,
        string $subject,
        string $view,
        array $data = [],
        ?string $pdfBytes = null,
        ?string $pdfFilename = null,
    ): void {
        $address = notification_email($recipientKey);

        if ($address === null) {
            throw new InvalidArgumentException(
                "No configured email address for recipient key '{$recipientKey}'. Set it in Settings → Notification Emails."
            );
        }

        Mail::to($address)->send(new ReportMail(
            mailSubject: $subject,
            mailView: $view,
            data: $data,
            pdfBytes: $pdfBytes,
            pdfFilename: $pdfFilename,
        ));
    }
}
