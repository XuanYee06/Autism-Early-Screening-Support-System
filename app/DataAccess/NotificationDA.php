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
}
