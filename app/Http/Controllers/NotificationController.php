<?php

namespace App\Http\Controllers;

use App\DataAccess\NotificationDA;
use App\Models\Notification;
use App\Models\ScreeningResult;
use App\Models\ScreeningTest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Domain Layer – <<controller>> NotificationController (P004 Metrics Signals, UC08)
 *
 * Method names follow Table 4.17. processScreeningResult() is called by
 * ScreeningController::triggerReminder() (SD006 / SD010) and by the follow-up
 * scheduler (app/Console/Commands/SendFollowUpReminders.php).
 */
class NotificationController extends Controller
{
    public function __construct(private NotificationDA $notificationDA)
    {
    }

    /** Displays the notification form for NGO staff. */
    public function showStaffNotificationForm(Request $request): View
    {
        $parents = User::where('role', User::ROLE_PARENT)
            ->get();

        $selectedParentID = $request->query('parentID');

        return view('notifications.create', [
            'parents' => $parents,
            'selectedParentID' => $selectedParentID,
        ]);
    }


    /** Saves a notification created by NGO staff. */
    public function storeStaffNotification(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parentID' => 'required|integer|exists:users,userID',
            'message' => 'required|string|max:255',
        ]);

        $parent = User::find($validated['parentID']);

        if ($parent === null || ! $parent->hasRole(User::ROLE_PARENT)) {
            return back()
                ->withInput()
                ->withErrors(['parentID' => 'Please select a valid parent.']);
        }

        $saved = $this->createNotification(
            (int) $parent->userID,
            $validated['message']
        );

        if (! $saved) {
            return back()
                ->withInput()
                ->withErrors(['notification' => 'Failed to send notification.']);
        }

        return back()->with('success', 'Notification sent successfully.');
    }


    /** Creates the automatic reminder for a completed screening result. True if it was saved. */
    public function processScreeningResult(ScreeningResult $result): bool
    {
        $message = $this->determineRecommendedAction($result);

        return $this->createNotification((int) $result->parentID, $message, (int) $result->screeningResultID);
    }

    /** Saves a new, unread notification. True if it was saved. */
    public function createNotification(int $parentID, string $message, ?int $screeningResultID = null): bool
    {
        $notification = new Notification([
            'parentID' => $parentID,
            'screeningResultID' => $screeningResultID,
            'message' => mb_substr($message, 0, 255),
            'createdDate' => now(),
            'isRead' => false,
        ]);

        try {
            return $this->notificationDA->saveNotification($notification);
        } catch (\Throwable $e) {
            Log::error('Notification could not be saved', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /** NotificationView (Figures 6.2.4.1–6.2.4.2). Runs behind jwt:PARENT. */
    public function getParentNotifications(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $this->notificationDA->findNotificationByParentID($this->parentID($request)),
        ]);
    }

    /** Table 4.17 markNotificationaAsRead(). A parent can only mark their own notifications. */
    public function markNotificationAsRead(Request $request, int $notificationID): RedirectResponse
    {
        $notification = $this->notificationDA->findById($notificationID);
        abort_if($notification === null || $notification->getParentID() !== $this->parentID($request), 404);

        if (! $this->notificationDA->updateNotificationStatus($notificationID)) {
            return back()->withErrors(['notification' => 'The notification could not be updated. Please try again.']);
        }

        return redirect()->route('notifications.index')->with('success', 'Notification marked as read.');
    }

    /** Deletes one notification. A parent can only delete their own notifications. */
    public function deleteNotification(Request $request, int $notificationID): RedirectResponse
    {
        $notification = $this->notificationDA->findById($notificationID);
        abort_if($notification === null || $notification->getParentID() !== $this->parentID($request), 404);

        if (! $this->notificationDA->deleteNotification($notificationID)) {
            return back()->withErrors(['notification' => 'The notification could not be deleted. Please try again.']);
        }

        return redirect()->route('notifications.index')->with('success', 'Notification deleted.');
    }

    /** The recommended next step for the risk level (US008). */
    public function determineRecommendedAction(ScreeningResult $result): string
    {
        $text = match ($result->riskLevel) {
            ScreeningTest::HIGH => "Your child's screening result shows a high risk. Please attend a professional assessment as soon as possible.",
            ScreeningTest::MEDIUM => "Your child's screening result shows a medium risk. We recommend further consultation with a healthcare professional.",
            default => "Your child's screening result shows a low risk. Please continue to monitor your child's development.",
        };

        return $text . ' ' . ScreeningResult::DISCLAIMER;
    }

    private function parentID(Request $request): int
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');

        return (int) $user->userID;
    }
}
