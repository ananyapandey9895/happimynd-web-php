<?php

namespace App\Console\Commands;

use App\Jobs\NotificationForSingleUser;
use App\Models\Assessment;
use App\Services\SmsService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Reminds users to retake HappiLIFE 26 weeks after they completed it.
 *
 * Only users who have shared a phone number are reminded. They get an SMS,
 * plus an in-app push (also saved to their notification list) when the app
 * has a device token for them. Each completed attempt is reminded once
 * (assessments.retake_reminder_sent_at), and a user who has already started
 * a newer attempt is skipped.
 */
class HappiLifeRetakeReminder extends Command
{
    protected $signature = 'happilife:retake-reminder
                            {--dry-run : List who would be reminded without sending anything}
                            {--limit=500 : Most users to remind in one run}';

    protected $description = 'Send SMS / push reminders to retake HappiLIFE 26 weeks after completing it';

    const WEEKS_AFTER_COMPLETION = 26;

    // Attempts finished longer ago than this are left alone, so the first run
    // does not text every user since launch. 0 = no limit.
    const MAX_WEEKS_AFTER_COMPLETION = 52;

    // Must match the DLT-approved template registered with GupShup, or Indian
    // carriers drop the SMS. Override with HAPPILIFE_RETAKE_SMS in .env.
    const DEFAULT_SMS = "Greeting from HappiMynd,\nIt has been 26 weeks since you took HappiLIFE. Retake it on the HappiMynd app to see how you have grown!";

    const PUSH_MESSAGE = "It's been 26 weeks since your HappiLIFE screening. Retake it now to see how you've grown!";

    public function handle(SmsService $sms)
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit  = max(1, (int) $this->option('limit'));

        $query = Assessment::query()
            ->whereNotNull('assessments.ended_at')
            ->whereNull('assessments.retake_reminder_sent_at')
            ->where('assessments.ended_at', '<=', Carbon::now()->subWeeks(self::WEEKS_AFTER_COMPLETION))
            // only the user's latest attempt: skip anyone who has started a newer one
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('assessments as newer')
                    ->whereColumn('newer.user_id', 'assessments.user_id')
                    ->whereColumn('newer.id', '>', 'assessments.id')
                    ->whereNull('newer.deleted_at');
            })
            ->whereHas('user', function ($q) {
                $q->whereNotNull('mobile')->where('mobile', '!=', '');
            })
            ->with('user.country')
            ->orderBy('assessments.ended_at')
            ->limit($limit);

        if (self::MAX_WEEKS_AFTER_COMPLETION > 0) {
            $query->where('assessments.ended_at', '>=', Carbon::now()->subWeeks(self::MAX_WEEKS_AFTER_COMPLETION));
        }

        $due = $query->get();

        if ($due->isEmpty()) {
            $this->info('No users are due a HappiLIFE retake reminder.');
            return 0;
        }

        if ($dryRun) {
            foreach ($due as $assessment) {
                $this->line("Would remind user {$assessment->user->id} ({$assessment->user->username}), completed " . $assessment->ended_at->format('d M Y'));
            }
            $this->info($due->count() . ' user(s) would be reminded. Nothing was sent.');
            return 0;
        }

        $smsText = env('HAPPILIFE_RETAKE_SMS', self::DEFAULT_SMS);
        $sent = 0;
        $failed = 0;

        foreach ($due as $assessment) {
            $user = $assessment->user;

            $smsSent = $sms->sendToUser($user, $smsText);

            $pushSent = false;
            if (!empty($user->device_token)) {
                try {
                    dispatch(new NotificationForSingleUser($user->device_token, self::PUSH_MESSAGE, $user->id));
                    $pushSent = true;
                } catch (\Throwable $e) {
                    Log::error('HappiLIFE retake push failed for user ' . $user->id . ': ' . $e->getMessage());
                }
            }

            if ($smsSent || $pushSent) {
                // Marked only on success, so a gateway outage is retried on the next run.
                $assessment->retake_reminder_sent_at = Carbon::now();
                $assessment->save();
                $sent++;
            } else {
                $failed++;
            }
        }

        $summary = "HappiLIFE retake reminders: {$sent} sent, {$failed} failed.";
        Log::info($summary);
        $this->info($summary);

        return 0;
    }
}
