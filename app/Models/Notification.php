<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Domain Layer – <<entity>> Notification (P004 Metrics Signals, UC08)
 *
 * A follow-up reminder sent to a parent (Section 5.2.8). Getter and setter names
 * follow Table 4.19.
 */
class Notification extends Model
{
    // A parent's "delete" only hides the notification (deletedAt is set). The row stays so the
    // follow-up scheduler can still see when the last reminder was sent.
    use SoftDeletes;

    public const DELETED_AT = 'deletedAt';

    protected $table = 'notifications';
    protected $primaryKey = 'notificationID';
    public $timestamps = false;

    protected $fillable = ['parentID', 'screeningResultID', 'message', 'createdDate', 'isRead', 'type', 'childID', 'therapistID', 'urgency'];

    // Category (purpose) of a notification. Rows saved before categories existed have no
    // type: they are SCREENING if linked to a result, otherwise ANNOUNCEMENT.
    public const TYPE_SCREENING = 'SCREENING';
    public const TYPE_FOLLOW_UP = 'FOLLOW_UP';
    public const TYPE_ANNOUNCEMENT = 'ANNOUNCEMENT';
    public const TYPE_CHILD_ALERT = 'CHILD_ALERT';          // the child tapped an urgent card (Child Mode)

    public const CATEGORIES = [
        self::TYPE_SCREENING => 'Screening reminders',
        self::TYPE_FOLLOW_UP => 'NGO follow-ups',
        self::TYPE_ANNOUNCEMENT => 'Messages from the NGO',
        self::TYPE_CHILD_ALERT => 'Alerts from the communication board',
    ];

    // Urgency.
    public const URGENT = 'URGENT';
    public const IMPORTANT = 'IMPORTANT';
    public const INFO = 'INFO';

    public const URGENCIES = [
        self::URGENT => 'Urgent',
        self::IMPORTANT => 'Important',
        self::INFO => 'For your information',
    ];

    /** Sends the email copy to a verified parent (NotificationMailer) after the row is saved. */
    protected static function booted(): void
    {
        static::created(function (Notification $notification) {
            app(\App\Support\NotificationMailer::class)->send($notification);
        });
    }

    public function result(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ScreeningResult::class, 'screeningResultID', 'screeningResultID');
    }

    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'parentID', 'userID');
    }

    public function category(): string
    {
        if ($this->type && isset(self::CATEGORIES[$this->type])) {
            return $this->type;
        }

        return $this->screeningResultID ? self::TYPE_SCREENING : self::TYPE_ANNOUNCEMENT;
    }

    public function urgencyLevel(): string
    {
        if ($this->urgency && isset(self::URGENCIES[$this->urgency])) {
            return $this->urgency;
        }

        return match ($this->category()) {
            self::TYPE_SCREENING => self::urgencyForRisk($this->result?->riskLevel),
            self::TYPE_FOLLOW_UP => self::IMPORTANT,
            default => self::INFO,
        };
    }

    /** HIGH risk is urgent, MEDIUM important, LOW for information. */
    public static function urgencyForRisk(?string $riskLevel): string
    {
        return match ($riskLevel) {
            ScreeningTest::HIGH => self::URGENT,
            ScreeningTest::MEDIUM => self::IMPORTANT,
            default => self::INFO,
        };
    }

    /** The child this notification is about, if any. */
    public function aboutChild(): ?Child
    {
        return $this->child ?? $this->result?->child;
    }

    /** Short title shown on the notification card and in the email subject. */
    public function title(): string
    {
        $name = $this->aboutChild()?->Cname;

        return match ($this->category()) {
            self::TYPE_SCREENING => $name ? __('Screening reminder for :name', ['name' => $name]) : __('Screening reminder'),
            self::TYPE_FOLLOW_UP => $name ? __('Follow-up from the NGO about :name', ['name' => $name]) : __('Follow-up from the NGO'),
            self::TYPE_CHILD_ALERT => $name ? __(':name needs you', ['name' => $name]) : __('Your child needs you'),
            default => $name ? __('Message from the NGO about :name', ['name' => $name]) : __('Message from the NGO'),
        };
    }

    /** For NGO follow-ups: the child and the therapist the child was assigned to. */
    public function child(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Child::class, 'childID', 'childID');
    }

    public function therapist(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Therapist::class, 'therapistID', 'therapistID');
    }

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
