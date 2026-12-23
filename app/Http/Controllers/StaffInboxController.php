<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\StaffNotification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * NGO Admin Portal – notification inbox. Alerts are created automatically
 * (e.g. a new medium- or high-risk screening result). Runs behind jwt:NGO_STAFF.
 */
class StaffInboxController extends Controller
{
    public const TABS = ['all', 'unread', 'urgent', 'HIGH', 'MEDIUM'];

    public function index(Request $request): View
    {
        $userID = $this->staffID($request);
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'all';

        $base = StaffNotification::where('userID', $userID);
        $counts = [
            'all' => (clone $base)->count(),
            'unread' => (clone $base)->where('isRead', false)->count(),
            'urgent' => (clone $base)->where('urgency', Notification::URGENT)->count(),
        ];
        $counts['HIGH'] = $counts['urgent'];
        $counts['MEDIUM'] = (clone $base)->where('urgency', Notification::IMPORTANT)->count();

        $query = (clone $base)->with(['child.parent', 'child.currentAssignment.therapist', 'result.test']);
        match ($tab) {
            'unread' => $query->where('isRead', false),
            'urgent', 'HIGH' => $query->where('urgency', Notification::URGENT),
            'MEDIUM' => $query->where('urgency', Notification::IMPORTANT),
            default => null,
        };

        return view('ngo.inbox.index', [
            'items' => $query->orderBy('isRead')->orderByDesc('createdDate')->orderByDesc('staffNotificationID')->paginate(20)->withQueryString(),
            'tab' => $tab,
            'counts' => $counts,
        ]);
    }

    /** Opens the child's record and marks the alert as read. */
    public function open(Request $request, int $id): RedirectResponse
    {
        $item = $this->own($request, $id);
        $item->update(['isRead' => true]);

        return $item->childID
            ? redirect()->route('ngo.children.show', $item->childID)
            : redirect()->route('ngo.inbox.index');
    }

    public function markRead(Request $request, int $id): RedirectResponse
    {
        $this->own($request, $id)->update(['isRead' => true]);

        return back()->with('success', __('Notification marked as read.'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $count = StaffNotification::where('userID', $this->staffID($request))->where('isRead', false)->update(['isRead' => true]);

        return back()->with('success', $count === 0 ? __('There are no unread notifications.') : __(':count notification(s) marked as read.', ['count' => $count]));
    }

    /** Bulk action on the ticked alerts: read = mark as read, delete = remove from the inbox. */
    public function bulkAction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => 'required|in:read,delete',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ], ['ids.required' => __('Please select at least one notification.')]);

        $query = StaffNotification::where('userID', $this->staffID($request))->whereIn('staffNotificationID', array_map('intval', $data['ids']));
        if ($data['action'] === 'read') {
            $count = $query->where('isRead', false)->update(['isRead' => true]);

            return back()->with('success', __(':count notification(s) marked as read.', ['count' => $count]));
        }
        $count = $query->delete();

        return back()->with('success', __(':count notification(s) deleted.', ['count' => $count]));
    }

    private function own(Request $request, int $id): StaffNotification
    {
        $item = StaffNotification::find($id);
        abort_if($item === null || (int) $item->userID !== $this->staffID($request), 404);

        return $item;
    }

    private function staffID(Request $request): int
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');

        return (int) $user->userID;
    }
}
