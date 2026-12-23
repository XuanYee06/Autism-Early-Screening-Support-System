<?php

namespace App\Support;

use App\Models\Child;
use App\Models\ScreeningTest;
use Illuminate\Support\Collection;

/**
 * All screening records of one child and their distribution details, for the
 * parent's "Download all records" (PDF and Excel):
 *  - records: every screening (newest first) with score, risk and at-risk answers
 *  - riskDistribution: how many screenings were low / medium / high
 *  - scoreBands: screenings per score band, with the score ranges used
 *  - questions: for every M-CHAT-R question, how often it was answered "at risk"
 */
class ChildHistory
{
    public static function build(Child $child): array
    {
        /** @var Collection<int, ScreeningTest> $tests */
        $tests = ScreeningTest::with('result')->where('childID', $child->childID)
            ->orderByDesc('dateTaken')->orderByDesc('testID')->get();

        $records = $tests->map(function (ScreeningTest $t) {
            $rows = collect($t->answerRows());

            return (object) [
                'test' => $t,
                'date' => $t->dateTaken,
                'age' => (int) $t->childAgeInMonths,
                'score' => (int) $t->totalScore,
                'questions' => $t->getQuestionCount() ?: 20,
                'risk' => $t->result?->riskLevel ?? $t->riskLevel,
                'atRisk' => $rows->where('isAtRisk', true)->count(),
                'rows' => $rows->keyBy('number'),
            ];
        });

        $count = max(1, $records->count());
        $riskDistribution = [];
        foreach (['LOW', 'MEDIUM', 'HIGH'] as $level) {
            $n = $records->where('risk', $level)->count();
            $riskDistribution[$level] = ['count' => $n, 'share' => $records->isEmpty() ? 0 : $n / $count];
        }

        [$lowMax, $mediumMax] = ScreeningTest::cutOffs();
        $scoreBands = [];
        foreach ([['LOW', 0, $lowMax], ['MEDIUM', $lowMax + 1, $mediumMax], ['HIGH', $mediumMax + 1, 20]] as [$level, $from, $to]) {
            $n = $records->filter(fn ($r) => $r->score >= $from && $r->score <= $to)->count();
            $scoreBands[$level] = ['range' => "{$from}–{$to}", 'count' => $n, 'share' => $records->isEmpty() ? 0 : $n / $count];
        }

        // Per question, oldest screening first so "trend" reads left to right.
        $chron = $records->reverse()->values();
        $numbers = $records->flatMap(fn ($r) => $r->rows->keys())->unique()->sort()->values();
        $questions = $numbers->map(function ($n) use ($chron, $records) {
            $answered = $chron->filter(fn ($r) => $r->rows->has($n));
            $times = $answered->filter(fn ($r) => $r->rows[$n]['isAtRisk'])->count();
            $latest = $records->first(fn ($r) => $r->rows->has($n));

            return (object) [
                'number' => $n,
                'question' => $latest?->rows[$n]['question'] ?? '',
                'answered' => $answered->count(),
                'atRiskTimes' => $times,
                'share' => $answered->count() ? $times / $answered->count() : 0,
                'latestAnswer' => $latest?->rows[$n]['answer'] ?? null,
                'latestAtRisk' => (bool) ($latest?->rows[$n]['isAtRisk'] ?? false),
                'history' => $chron->map(fn ($r) => $r->rows->has($n) ? ($r->rows[$n]['isAtRisk'] ? '!' : '') . $r->rows[$n]['answer'] : '–')->all(),
            ];
        });

        $first = $records->last();
        $latest = $records->first();

        return [
            'child' => $child,
            'records' => $records,
            'chron' => $chron,
            'riskDistribution' => $riskDistribution,
            'scoreBands' => $scoreBands,
            'questions' => $questions,
            'summary' => [
                'screenings' => $records->count(),
                'first' => $first,
                'latest' => $latest,
                'change' => $records->count() > 1 ? $latest->score - $first->score : null,
                'average' => $records->isEmpty() ? null : round($records->avg('score'), 1),
                'lowest' => $records->min('score'),
                'highest' => $records->max('score'),
            ],
        ];
    }
}
