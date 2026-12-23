<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * NGO notification inbox. One row per NGO staff member. Created automatically,
 * e.g. when a new Medium or High risk screening result is recorded (StaffAlerts).
 */
class StaffNotification extends Model
{
    public const TYPE_RISK_ALERT = 'RISK_ALERT';

    public const TYPES = [
        self::TYPE_RISK_ALERT => 'Risk alerts',
    ];

    protected $table = 'staff_notifications';
    protected $primaryKey = 'staffNotificationID';
    public $timestamps = false;

    protected $fillable = ['userID', 'type', 'urgency', 'title', 'message', 'childID', 'screeningResultID', 'isRead', 'createdDate'];

    protected $casts = [
        'isRead' => 'boolean',
        'createdDate' => 'datetime',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'childID', 'childID');
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(ScreeningResult::class, 'screeningResultID', 'screeningResultID');
    }
}
