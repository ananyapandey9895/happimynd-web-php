<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Sends a single HTML email through SendGrid's Web API (HTTPS) instead of SMTP.
 *
 * Uses SENDGRID_API_KEY (config/twilio.php) and the app's MAIL_FROM_ADDRESS /
 * MAIL_FROM_NAME as the sender, which must be a verified sender in SendGrid.
 */
class SendGridMailService
{
    public static function isConfigured(): bool
    {
        return !empty(config('twilio.sendgrid_api_key')) && !empty(config('mail.from.address'));
    }

    /**
     * @return bool true when SendGrid accepted the message (HTTP 2xx)
     */
    public function send(string $toEmail, ?string $toName, string $subject, string $html, ?string $attachmentPath = null, string $attachmentName = 'attachment.pdf'): bool
    {
        if (!self::isConfigured()) {
            Log::error('SendGrid email to ' . $toEmail . ' not sent: SENDGRID_API_KEY or MAIL_FROM_ADDRESS is not set.');
            return false;
        }

        try {
            $email = new \SendGrid\Mail\Mail();
            $email->setFrom(config('mail.from.address'), config('mail.from.name'));
            $email->setSubject($subject);
            $email->addTo($toEmail, $toName ?: null);
            $email->addContent('text/html', $html);

            if ($attachmentPath && is_file($attachmentPath)) {
                $email->addAttachment(
                    base64_encode(file_get_contents($attachmentPath)),
                    'application/pdf',
                    $attachmentName,
                    'attachment'
                );
            }

            $response = (new \SendGrid(config('twilio.sendgrid_api_key')))->send($email);
        } catch (\Throwable $e) {
            Log::error('SendGrid email to ' . $toEmail . ' failed: ' . $e->getMessage());
            return false;
        }

        if ($response->statusCode() < 200 || $response->statusCode() >= 300) {
            Log::error('SendGrid rejected email to ' . $toEmail . ' (HTTP ' . $response->statusCode() . '): ' . $response->body());
            return false;
        }

        return true;
    }
}
