<?php

namespace App\DataAccess;

use App\Models\MchatQuestion;
use App\Models\MchatSetting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Data Access Layer – MchatQuestionDA (P002 Screening)
 * Reads and writes `mchat_questions` and `mchat_settings`.
 */
class MchatQuestionDA
{
    /** Questions parents answer, in display order. */
    public function getActiveQuestions(): Collection
    {
        return MchatQuestion::where('isActive', true)->orderBy('sortOrder')->orderBy('questionID')->get();
    }

    /** All questions, hidden ones included, for the NGO page. */
    public function getAllQuestions(): Collection
    {
        return MchatQuestion::orderBy('sortOrder')->orderBy('questionID')->get();
    }

    public function findById(int $questionID): ?MchatQuestion
    {
        return MchatQuestion::find($questionID);
    }

    /** INSERT a new NGO question at the end and return its questionID. */
    public function insertQuestion(array $details, int $staffID): int
    {
        $question = MchatQuestion::create($details + [
            'sortOrder' => (int) MchatQuestion::max('sortOrder') + 1,
            'officialItem' => null,
            'isActive' => true,
            'updatedBy' => $staffID,
            'updatedAt' => now(),
        ]);

        return (int) $question->questionID;
    }

    public function updateQuestion(MchatQuestion $question, array $details, int $staffID): bool
    {
        $question->fill($details);
        $question->updatedBy = $staffID;
        $question->updatedAt = now();

        return $question->save();
    }

    public function setActive(MchatQuestion $question, bool $active, int $staffID): bool
    {
        return $this->updateQuestion($question, ['isActive' => $active], $staffID);
    }

    /** Swaps the question with its neighbour above ('up') or below ('down'). */
    public function move(MchatQuestion $question, string $direction, int $staffID): bool
    {
        return DB::transaction(function () use ($question, $direction, $staffID) {
            $this->renumber();
            $question->refresh();

            $neighbour = MchatQuestion::where('sortOrder', $direction === 'up' ? '<' : '>', $question->sortOrder)
                ->orderBy('sortOrder', $direction === 'up' ? 'desc' : 'asc')
                ->first();
            if ($neighbour === null) {
                return false;
            }

            [$question->sortOrder, $neighbour->sortOrder] = [$neighbour->sortOrder, $question->sortOrder];
            $neighbour->save();

            return $this->updateQuestion($question, [], $staffID);
        });
    }

    /** Only NGO-added questions can be deleted; official items can only be hidden. */
    public function deleteQuestion(MchatQuestion $question): bool
    {
        if ($question->isOfficial()) {
            return false;
        }

        return (bool) $question->delete();
    }

    public function getSettings(): MchatSetting
    {
        return MchatSetting::query()->first() ?? MchatSetting::create([
            'lowMax' => (int) config('mchat.low_max', 2),
            'mediumMax' => (int) config('mchat.medium_max', 7),
        ]);
    }

    public function updateSettings(int $lowMax, int $mediumMax, int $staffID): bool
    {
        $settings = $this->getSettings();
        $settings->fill(['lowMax' => $lowMax, 'mediumMax' => $mediumMax, 'updatedBy' => $staffID, 'updatedAt' => now()]);

        return $settings->save();
    }

    /**
     * Puts back the official M-CHAT-R: the 20 items with their original wording,
     * at-risk answers and order, all shown; NGO questions hidden (not deleted);
     * cut-offs 2 and 7. Translations are kept.
     */
    public function resetToOfficial(int $staffID): void
    {
        DB::transaction(function () use ($staffID) {
            $reverse = (array) config('mchat.reverse_items', [2, 5, 12]);
            $official = (array) config('mchat.questions', []);
            $count = count($official);

            foreach ($official as $n => $text) {
                MchatQuestion::updateOrCreate(['officialItem' => $n], [
                    'sortOrder' => $n,
                    'questionText' => $text,
                    'atRiskAnswer' => in_array($n, $reverse, true) ? 'Yes' : 'No',
                    'isActive' => true,
                    'updatedBy' => $staffID,
                    'updatedAt' => now(),
                ]);
            }

            $next = $count;
            foreach (MchatQuestion::whereNull('officialItem')->orderBy('sortOrder')->get() as $custom) {
                $custom->fill(['sortOrder' => ++$next, 'isActive' => false, 'updatedBy' => $staffID, 'updatedAt' => now()])->save();
            }

            $this->updateSettings((int) config('mchat.low_max', 2), (int) config('mchat.medium_max', 7), $staffID);
        });
    }

    /** True when parents get exactly the official 20 items, unchanged, with the official cut-offs. */
    public function isOfficialQuestionnaire(): bool
    {
        $active = $this->getActiveQuestions();
        $official = (array) config('mchat.questions', []);

        if ($active->count() !== count($official) || ! $this->getSettings()->isOfficial()) {
            return false;
        }

        foreach ($active->values() as $i => $question) {
            if ($question->officialItem !== $i + 1 || $question->isModified()) {
                return false;
            }
        }

        return true;
    }

    /** Gives sortOrder 1, 2, 3 … in the current order, so moves never hit equal values. */
    private function renumber(): void
    {
        foreach ($this->getAllQuestions()->values() as $i => $question) {
            if ($question->sortOrder !== $i + 1) {
                $question->sortOrder = $i + 1;
                $question->save();
            }
        }
    }
}
