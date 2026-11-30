<?php

namespace App\Services;

use App\Models\Coupon;
use Spatie\SimpleExcel\SimpleExcelReader;

/**
 * Emails a coupon code to a list of people, the same way HappiMynd codes are
 * emailed from Generate Codes: an Excel/CSV of names and emails, an editable
 * body with [[placeholders]] and an optional PDF attachment.
 */
class CouponEmailService
{
    const DEFAULT_SUBJECT = 'Your HappiMynd coupon code';

    const DEFAULT_BODY = '<p>Hi [[name]],</p>'
        . '<p>Here is your HappiMynd coupon code: <strong>[[coupon]]</strong></p>'
        . '<p>It gives you <strong>[[discount]]% off</strong> on [[plans]]. Apply it at checkout on the HappiMynd app or website before <strong>[[expiry]]</strong>.</p>'
        . '<p>Take care,<br>Team HappiMynd</p>';

    const PLACEHOLDERS = ['[[name]]', '[[coupon]]', '[[discount]]', '[[plans]]', '[[expiry]]'];

    /**
     * Reads recipients from the uploaded sheet. Uses the same columns as the
     * HappiMynd code email sheet: "email_address" and "name".
     *
     * @return array{recipients: array<int, array{email: string, name: string}>, skipped: int}
     * @throws \Exception when the sheet does not have an email_address column
     */
    public function readRecipients($file): array
    {
        $path = \Storage::disk('public')->putFile('coupon-emails', $file);
        $rows = SimpleExcelReader::create(storage_path('app/public/' . $path))->getRows();

        $recipients = [];
        $skipped = 0;
        foreach ($rows as $row) {
            if (!array_key_exists('email_address', $row)) {
                throw new \Exception('The file must have an "email_address" column (and optionally a "name" column), the same as the HappiMynd code email sheet.');
            }
            $email = strtolower(trim((string) $row['email_address']));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || isset($recipients[$email])) {
                $skipped++;
                continue;
            }
            $recipients[$email] = ['email' => $email, 'name' => trim((string) ($row['name'] ?? ''))];
        }

        return ['recipients' => array_values($recipients), 'skipped' => $skipped];
    }

    /**
     * Fills the [[placeholders]] for one recipient. Values are HTML-escaped for
     * the body; pass $html = false for the plain-text subject line.
     */
    public function fill(string $text, Coupon $coupon, string $name, string $planNames, bool $html = true): string
    {
        $values = [
            $name !== '' ? $name : 'there',
            $coupon->code,
            rtrim(rtrim(number_format((float) $coupon->discount_percent, 2, '.', ''), '0'), '.'),
            $planNames,
            $coupon->expired_at ? $coupon->expired_at->format('d M Y') : 'it expires',
        ];

        return str_replace(self::PLACEHOLDERS, $html ? array_map('e', $values) : $values, $text);
    }

    public function planNames(Coupon $coupon): string
    {
        $names = $coupon->couponPlan()->with('plan.package')->get()
            ->map(function ($couponPlan) {
                $name = optional(optional($couponPlan->plan)->package)->name;
                // Same display names as the admin coupon list
                if ($name === 'HappiLIFE Summary Reading') return 'HappiLEARN';
                if ($name === 'HappiLIFE Screening') return 'HappiLIFE Awareness Tool';
                return $name;
            })
            ->filter()->unique()->values();

        return $names->isEmpty() ? 'HappiMynd plans' : $names->implode(', ');
    }
}
