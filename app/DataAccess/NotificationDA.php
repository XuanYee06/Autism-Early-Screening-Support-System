<?php

namespace App\DataAccess;

use App\Models\Notification;
use Illuminate\Database\Eloquent\Collection;

/** Data Access Layer – NotificationDA (P004, Table 4.20). Reads and writes `notifications`. */
class NotificationDA
{
    /** INSERT the notification. True if it was saved. */
    public function saveNotification(Notification $notification): bool
    {
        return $notification->save();
    }

    /** All notifications of one parent, newest first. */
    public function findNotificationByParentID(int $parentID): Collection
    {
        return Notification::where('parentID', $parentID)
            ->orderByDesc('createdDate')
            ->orderByDesc('notificationID')
            ->get();
    }

    public function findById(int $notificationID): ?Notification
    {
        return Notification::find($notificationID);
    }

    /** Set isRead = true. True if one row was updated. */
    public function updateNotificationStatus(int $notificationID): bool
    {
        return Notification::where('notificationID', $notificationID)->update(['isRead' => true]) === 1;
    }

    /** Hide the notification from the parent (soft delete). True if one row was updated. */
    public function deleteNotification(int $notificationID): bool
    {
        return Notification::where('notificationID', $notificationID)->delete() === 1;
    }

    public function countUnread(int $parentID): int
    {
        return Notification::where('parentID', $parentID)->where('isRead', false)->count();
    }

    /** Notifications this parent deleted, most recently deleted first (they can be restored). */
    public function findDeletedByParentID(int $parentID): Collection
    {
        return Notification::onlyTrashed()
            ->where('parentID', $parentID)
            ->orderByDesc('deletedAt')
            ->get();
    }

    public function findDeletedById(int $notificationID): ?Notification
    {
        return Notification::onlyTrashed()->find($notificationID);
    }

    public function restoreNotification(Notification $notification): bool
    {
        return (bool) $notification->restore();
    }

    /** Sets isRead = true on all of this parent's unread notifications. Returns how many were updated. */
    public function markAllAsRead(int $parentID): int
    {
        return Notification::where('parentID', $parentID)->where('isRead', false)->update(['isRead' => true]);
    }

    /**
     * Applies read / delete / restore to the given notifications of this parent only
     * (IDs of other parents are ignored). Returns how many were changed.
     */
    public function bulkUpdate(int $parentID, array $ids, string $action): int
    {
        $ids = array_map('intval', $ids);

        return match ($action) {
            'read' => Notification::where('parentID', $parentID)->whereIn('notificationID', $ids)->where('isRead', false)->update(['isRead' => true]),
            'delete' => Notification::where('parentID', $parentID)->whereIn('notificationID', $ids)->delete(),
            'restore' => Notification::onlyTrashed()->where('parentID', $parentID)->whereIn('notificationID', $ids)->restore(),
            default => 0,
        };
    }
}
