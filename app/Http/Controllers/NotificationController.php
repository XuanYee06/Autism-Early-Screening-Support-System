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
            ->with('children')
            ->get();

        $selectedParentID = $request->query('parentID');

        return view('notifications.create', [
            'parents' => $parents,
            'selectedParentID' => $selectedParentID,
            'selectedChildID' => $request->query('childID'),
            'urgencies' => Notification::URGENCIES,
        ]);
    }


    /** Saves a notification created by NGO staff. */
    public function storeStaffNotification(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parentID' => 'required|integer|exists:users,userID',
            'message' => 'required|string|max:255',
            'childID' => 'nullable|integer',
            'urgency' => 'nullable|in:' . implode(',', array_keys(Notification::URGENCIES)),
        ]);

        $parent = User::find($validated['parentID']);

        if ($parent === null || ! $parent->hasRole(User::ROLE_PARENT)) {
            return back()
                ->withInput()
                ->withErrors(['parentID' => __('Please select a valid parent.')]);
        }

        // Optional: the child the message is about (must be this parent's child).
        $childID = null;
        if (! empty($validated['childID'])) {
            $child = $parent->children()->where('childID', $validated['childID'])->first();
            if ($child === null) {
                return back()->withInput()->withErrors(['childID' => __('Please select one of this parent\'s children.')]);
            }
            $childID = (int) $child->childID;
        }

        $saved = $this->createNotification(
            (int) $parent->userID,
            $validated['message'],
            null,
            [
                'type' => Notification::TYPE_ANNOUNCEMENT,
                'urgency' => $validated['urgency'] ?? Notification::INFO,
                'childID' => $childID,
            ]
        );

        if (! $saved) {
            return back()
                ->withInput()
                ->withErrors(['notification' => __('Failed to send notification.')]);
        }

        return back()->with('success', __('Notification sent successfully.'));
    }


    /** Creates the automatic reminder for a completed screening result. True if it was saved. */
    public function processScreeningResult(ScreeningResult $result): bool
    {
        $message = $this->determineRecommendedAction($result);

        return $this->createNotification((int) $result->parentID, $message, (int) $result->screeningResultID, [
            'type' => Notification::TYPE_SCREENING,
            'childID' => $result->childID,
            'urgency' => Notification::urgencyForRisk($result->riskLevel),
        ]);
    }

    /**
     * Saves a new, unread notification. True if it was saved.
     * $extra may hold type (category), urgency and childID. A verified parent also gets
     * an email copy (Notification::booted → NotificationMailer).
     */
    public function createNotification(int $parentID, string $message, ?int $screeningResultID = null, array $extra = []): bool
    {
        $notification = new Notification(array_merge([
            'parentID' => $parentID,
            'screeningResultID' => $screeningResultID,
            'message' => mb_substr($message, 0, 255),
            'createdDate' => now(),
            'isRead' => false,
        ], array_intersect_key($extra, array_flip(['type', 'urgency', 'childID', 'therapistID']))));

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
        $parentID = $this->parentID($request);
        $tab = (string) $request->query('tab', 'all');
        $tabs = ['all', 'unread', 'urgent', 'SCREENING', 'FOLLOW_UP', 'ANNOUNCEMENT', 'deleted'];
        $tab = in_array($tab, $tabs, true) ? $tab : 'all';

        $all = $this->notificationDA->findNotificationByParentID($parentID);
        $all->load(['child', 'result.child', 'therapist']);
        $deleted = $this->notificationDA->findDeletedByParentID($parentID);
        $deleted->load(['child', 'result.child', 'therapist']);

        /** @var User $parent */
        $parent = $request->attributes->get('authUser');
        $prefs = $parent->notificationPreferences();

        $counts = [
            'all' => $all->count(),
            'unread' => $all->where('isRead', false)->count(),
            'urgent' => $all->filter(fn ($n) => $n->urgencyLevel() === Notification::URGENT)->count(),
            'deleted' => $deleted->count(),
        ];
        foreach (array_keys(Notification::CATEGORIES) as $category) {
            $counts[$category] = $all->filter(fn ($n) => $n->category() === $category)->count();
        }

        $shown = match ($tab) {
            'deleted' => $deleted,
            'unread' => $all->where('isRead', false),
            'urgent' => $all->filter(fn ($n) => $n->urgencyLevel() === Notification::URGENT),
            'all' => $prefs['showInfo'] ? $all : $all->filter(fn ($n) => $n->urgencyLevel() !== Notification::INFO || ! $n->isRead),
            default => $all->filter(fn ($n) => $n->category() === $tab),
        };

        // Urgent first, then newest first (the list from the DA is already newest first).
        $order = [Notification::URGENT => 0, Notification::IMPORTANT => 1, Notification::INFO => 2];
        if ($tab !== 'deleted') {
            $shown = $shown->sortBy(fn ($n) => sprintf('%d|%d|%s', $n->isRead ? 1 : 0, $n->isRead ? 0 : $order[$n->urgencyLevel()], 9999999999 - $n->createdDate->timestamp))->values();
        }

        return view('notifications.index', [
            'notifications' => $shown,
            'tab' => $tab,
            'counts' => $counts,
            'emailOn' => $parent->isEmailVerified() && $prefs['email'],
            'verified' => $parent->isEmailVerified(),
        ]);
    }

    /** Marks every unread notification of this parent as read. */
    public function markAllAsRead(Request $request): RedirectResponse
    {
        $count = $this->notificationDA->markAllAsRead($this->parentID($request));

        return back()->with('success', $count === 0 ? __('There are no unread notifications.') : __(':count notification(s) marked as read.', ['count' => $count]));
    }

    /**
     * Bulk action on the notifications the parent ticked (or "select all"):
     * read = mark as read, delete = move to Recently deleted, restore = bring back.
     */
    public function bulkAction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => 'required|in:read,delete,restore',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ], ['ids.required' => __('Please select at least one notification.')]);

        $count = $this->notificationDA->bulkUpdate($this->parentID($request), $data['ids'], $data['action']);
        $message = match ($data['action']) {
            'read' => __(':count notification(s) marked as read.', ['count' => $count]),
            'delete' => __(':count notification(s) deleted. You can restore them from Recently deleted.', ['count' => $count]),
            default => __(':count notification(s) restored.', ['count' => $count]),
        };

        return back()->with('success', $message);
    }

    /** Brings back a notification the parent deleted. */
    public function restoreNotification(Request $request, int $notificationID): RedirectResponse
    {
        $notification = $this->notificationDA->findDeletedById($notificationID);
        abort_if($notification === null || $notification->getParentID() !== $this->parentID($request), 404);

        $this->notificationDA->restoreNotification($notification);

        return redirect()->route('notifications.index', ['tab' => 'deleted'])->with('success', __('Notification restored.'));
    }

    /** Notification preferences page. */
    public function showPreferences(Request $request): View
    {
        /** @var User $parent */
        $parent = $request->attributes->get('authUser');

        return view('notifications.preferences', [
            'prefs' => $parent->notificationPreferences(),
            'categories' => Notification::CATEGORIES,
            'verified' => $parent->isEmailVerified(),
            'email' => $parent->email,
        ]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        /** @var User $parent */
        $parent = $request->attributes->get('authUser');

        $categories = [];
        foreach (array_keys(Notification::CATEGORIES) as $category) {
            $categories[$category] = in_array($category, (array) $request->input('categories', []), true);
        }

        $parent->setNotificationPreferences([
            'email' => $request->boolean('email'),
            'emailUrgentOnly' => $request->input('emailWhich') === 'urgent',
            'categories' => $categories,
            'showInfo' => $request->boolean('showInfo'),
        ]);
        $parent->save();

        return redirect()->route('notifications.preferences')->with('success', __('Notification preferences saved.'));
    }

    /** Table 4.17 markNotificationaAsRead(). A parent can only mark their own notifications. */
    public function markNotificationAsRead(Request $request, int $notificationID): RedirectResponse
    {
        $notification = $this->notificationDA->findById($notificationID);
        abort_if($notification === null || $notification->getParentID() !== $this->parentID($request), 404);

        if (! $this->notificationDA->updateNotificationStatus($notificationID)) {
            return back()->withErrors(['notification' => __('The notification could not be updated. Please try again.')]);
        }

        return redirect()->route('notifications.index')->with('success', __('Notification marked as read.'));
    }

    /** Deletes one notification. A parent can only delete their own notifications. */
    public function deleteNotification(Request $request, int $notificationID): RedirectResponse
    {
        $notification = $this->notificationDA->findById($notificationID);
        abort_if($notification === null || $notification->getParentID() !== $this->parentID($request), 404);

        if (! $this->notificationDA->deleteNotification($notificationID)) {
            return back()->withErrors(['notification' => __('The notification could not be deleted. Please try again.')]);
        }

        return redirect()->route('notifications.index')->with('success', __('Notification deleted.'));
    }

    /** The recommended next step for the risk level (US008). */
    public function determineRecommendedAction(ScreeningResult $result): string
    {
        // The child's name makes the reminder clear for parents with more than one child.
        $who = $result->child ? $result->child->Cname . "'s" : "Your child's";
        $text = match ($result->riskLevel) {
            ScreeningTest::HIGH => "{$who} screening result shows a high risk. Please attend a professional assessment as soon as possible.",
            ScreeningTest::MEDIUM => "{$who} screening result shows a medium risk. We recommend further consultation with a healthcare professional.",
            default => "{$who} screening result shows a low risk. Please continue to monitor your child's development.",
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
