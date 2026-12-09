<?php

namespace App\Console\Commands;

use App\DataAccess\ScreeningResultDA;
use App\Http\Controllers\NotificationController;
use Illuminate\Console\Command;

/**
 * P004 automated scheduler (Sprint 4, US008): sends another follow-up reminder
 * for Medium/High results every `follow_up_days` days until `max_follow_ups`
 * reminders have been sent. Scheduled daily in routes/console.php.
 */
class SendFollowUpReminders extends Command
{
    protected $signature = 'aesss:follow-up-reminders';
    protected $description = 'Send follow-up reminders for Medium and High risk screening results';

    public function handle(ScreeningResultDA $resultDA, NotificationController $notifications): int
    {
        $due = $resultDA->findDueForFollowUp(
            (int) config('aesss.max_follow_ups', 3),
            (int) config('aesss.follow_up_days', 14)
        );

        $sent = 0;
        foreach ($due as $result) {
            if ($notifications->processScreeningResult($result)) {
                $result->increaseFollowUpCount();
                $resultDA->updateFollowUpCount($result);
                $sent++;
            }
        }

        $this->info("Sent {$sent} follow-up reminder(s).");

        return self::SUCCESS;
    }
}
