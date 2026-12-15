<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Domain Layer – <<entity>> MchatQuestion (P002 Screening, edited by NGO staff)
 *
 * One question of the screening questionnaire. The 20 official M-CHAT-R items
 * have officialItem 1–20; questions added by the NGO have officialItem NULL.
 * atRiskAnswer is the answer that scores one point.
 */
class MchatQuestion extends Model
{
    public const ANSWERS = ['Yes', 'No'];

    protected $table = 'mchat_questions';
    protected $primaryKey = 'questionID';
    public $timestamps = false;

    protected $fillable = [
        'sortOrder', 'officialItem', 'questionText', 'questionText_ms', 'questionText_zh',
        'atRiskAnswer', 'isActive', 'updatedBy', 'updatedAt',
    ];

    protected $casts = [
        'isActive' => 'boolean',
        'sortOrder' => 'integer',
        'officialItem' => 'integer',
        'updatedAt' => 'datetime',
    ];

    /** The question in the parent's language, falling back to English. */
    public function textFor(string $locale): string
    {
        $translated = match ($locale) {
            'ms' => $this->questionText_ms,
            'zh' => $this->questionText_zh,
            default => null,
        };

        return filled($translated) ? $translated : $this->questionText;
    }

    public function isOfficial(): bool
    {
        return $this->officialItem !== null;
    }

    /** The official wording and at-risk answer, or null for an NGO-added question. */
    public function officialVersion(): ?array
    {
        if (! $this->isOfficial()) {
            return null;
        }

        $text = config('mchat.questions.' . $this->officialItem);
        if ($text === null) {
            return null;
        }

        $reverse = (array) config('mchat.reverse_items', [2, 5, 12]);

        return [
            'questionText' => $text,
            'atRiskAnswer' => in_array($this->officialItem, $reverse, true) ? 'Yes' : 'No',
        ];
    }

    /** True if an official item's English wording or at-risk answer was changed. */
    public function isModified(): bool
    {
        $official = $this->officialVersion();

        return $official !== null
            && ($official['questionText'] !== $this->questionText || $official['atRiskAnswer'] !== $this->atRiskAnswer);
    }
}
