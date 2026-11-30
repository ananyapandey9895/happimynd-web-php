<?php

namespace App\Jobs;

use App\Models\Coupon;
use App\Services\CouponEmailService;
use App\Services\SendGridMailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Markdown;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Emails a coupon code to one batch of recipients through the SendGrid API.
 * The controller splits large lists into batches so one job never runs too long.
 */
class CouponEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    const BATCH_SIZE = 50;

    // A failed batch is not retried, so nobody in it gets the same email twice.
    public $tries = 1;

    public $couponId;
    public $recipients;
    public $subject;
    public $body;
    public $attachmentPath;

    /**
     * @param array<int, array{email: string, name: string}> $recipients
     */
    public function __construct(int $couponId, array $recipients, string $subject, string $body, ?string $attachmentPath = null)
    {
        $this->couponId = $couponId;
        $this->recipients = $recipients;
        $this->subject = $subject;
        $this->body = $body;
        $this->attachmentPath = $attachmentPath;
    }

    public function handle(CouponEmailService $couponEmails, SendGridMailService $sendGrid, Markdown $markdown)
    {
        $coupon = Coupon::find($this->couponId);
        if (!$coupon) {
            Log::error('Coupon email job: coupon ' . $this->couponId . ' no longer exists, nothing sent.');
            return;
        }

        $planNames = $couponEmails->planNames($coupon);
        $sent = 0;
        $failed = [];

        foreach ($this->recipients as $recipient) {
            $subject = $couponEmails->fill($this->subject, $coupon, $recipient['name'], $planNames, false);
            $body = $couponEmails->fill($this->body, $coupon, $recipient['name'], $planNames);
            // Same HappiMynd-branded markdown layout as the HappiMynd code email
            $html = (string) $markdown->render('emails.coupon_email', ['body' => $body]);

            if ($sendGrid->send($recipient['email'], $recipient['name'], $subject, $html, $this->attachmentPath, 'HappiMynd Process Note.pdf')) {
                $sent++;
            } else {
                $failed[] = $recipient['email'];
            }
        }

        Log::info('Coupon ' . $coupon->code . ' emailed via SendGrid: ' . $sent . ' sent, ' . count($failed) . ' failed'
            . ($failed ? ' (' . implode(', ', $failed) . ')' : '') . '.');
    }

    public function failed(\Throwable $e)
    {
        Log::critical('Coupon email job for coupon ' . $this->couponId . ' failed: ' . $e->getMessage());
    }
}
