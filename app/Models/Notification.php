<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Domain Layer – <<entity>> Notification (P004 Metrics Signals, UC08)
 *
 * A follow-up reminder sent to a parent (Section 5.2.8). Getter and setter names
 * follow Table 4.19.
 */
class Notification extends Model
{
    protected $table = 'notifications';
    protected $primaryKey = 'notificationID';
    public $timestamps = false;

    protected $fillable = ['parentID', 'screeningResultID', 'message', 'createdDate', 'isRead'];

    protected $casts = [
        'createdDate' => 'datetime',
        'isRead' => 'boolean',
    ];

    public function getNotificationID(): int
    {
        return (int) $this->notificationID;
    }

    public function getParentID(): int
    {
        return (int) $this->parentID;
    }

    public function getMessage(): string
    {
        return (string) $this->message;
    }

    public function getIsRead(): bool
    {
        return (bool) $this->isRead;
    }

    public function setIsRead(bool $status): void
    {
        $this->isRead = $status;
    }
}
