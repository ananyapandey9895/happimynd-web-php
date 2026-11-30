<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends a plain text SMS to a user through GupShup, the same gateway and
 * domestic / international accounts used for mobile OTPs (see OTPService).
 *
 * Indian numbers only get delivered if the text matches a DLT-approved template.
 */
class SmsService
{
    public function sendToUser(User $user, string $message): bool
    {
        $mobile = preg_replace('/\D/', '', (string) $user->mobile);
        if ($mobile === '') {
            return false;
        }

        $countryCode = optional($user->country)->code;
        $isDomestic  = is_null($countryCode) || (string) $countryCode === '0091';

        try {
            $response = Http::timeout(15)->get('https://enterprise.smsgupshup.com/GatewayAPI/rest', [
                'method'      => 'SendMessage',
                'send_to'     => $isDomestic ? $mobile : $countryCode . $mobile,
                'msg'         => $message,
                'msg_type'    => 'TEXT',
                'userid'      => $isDomestic ? env('GUPSUP_USER_ID') : env('GUPSUP_INTL_USER_ID'),
                'auth_scheme' => 'plain',
                'password'    => $isDomestic ? env('GUPSUP_PASSWORD') : env('GUPSUP_INTL_PASSWORD'),
                'v'           => 1.1,
                'format'      => 'text',
            ]);
        } catch (\Throwable $e) {
            Log::error('SMS to user ' . $user->id . ' failed: ' . $e->getMessage());
            return false;
        }

        // GupShup answers "success | <number> | <id>" or "error | <code> | <reason>"
        $status = strtolower(trim(explode('|', $response->body())[0] ?? ''));
        if (!$response->successful() || $status !== 'success') {
            Log::error('SMS to user ' . $user->id . ' rejected: ' . $response->body());
            return false;
        }

        return true;
    }
}
