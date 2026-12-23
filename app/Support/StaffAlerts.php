<?php

namespace App\Support;

use App\Models\Notification;
use App\Models\ScreeningResult;
use App\Models\ScreeningTest;
use App\Models\StaffNotification;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/** Creates NGO inbox notifications (staff_notifications) for every NGO staff member. */
class StaffAlerts
{
    /** A new Medium or High risk result: alert every NGO staff member. Returns how many rows were created. */
    public function newResult(ScreeningResult $result): int
    {
        if (! in_array($result->riskLevel, [ScreeningTest::MEDIUM, ScreeningTest::HIGH], true)) {
            return 0;
        }

        try {
            $child = $result->child;
            $test = $result->test;
            $name = $child?->Cname ?? __('A child');
            $riskLabel = $result->riskLevel === ScreeningTest::HIGH ? 'high-risk' : 'medium-risk';

            $therapist = $child?->currentAssignment?->therapist;
            $message = sprintf(
                '%s%s scored %d on the M-CHAT-R on %s. Parent: %s.%s',
                $name,
                $test ? ' (' . (int) $test->childAgeInMonths . ' months)' : '',
                (int) ($test?->totalScore ?? 0),
                ($result->reportDate ?? now())->format('d M Y'),
                $child?->parent?->Pname ?? '-',
                $therapist ? ' Therapist: ' . $therapist->fullName . '.' : ' No therapist assigned yet.'
            );

            $staff = User::where('role', User::ROLE_NGO_STAFF)->pluck('userID');
            foreach ($staff as $userID) {
                StaffNotification::create([
                    'userID' => $userID,
                    'type' => StaffNotification::TYPE_RISK_ALERT,
                    'urgency' => Notification::urgencyForRisk($result->riskLevel),
                    'title' => "New {$riskLabel} result: {$name}",
                    'message' => mb_substr($message, 0, 500),
                    'childID' => $result->childID,
                    'screeningResultID' => $result->screeningResultID,
                    'isRead' => false,
                    'createdDate' => now(),
                ]);
            }

            return $staff->count();
        } catch (\Throwable $e) {
            Log::error('NGO alert could not be created', ['error' => $e->getMessage()]);

            return 0;
        }
    }
}
