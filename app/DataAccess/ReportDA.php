<?php

namespace App\DataAccess;

use App\Models\Child;
use App\Models\Notification;
use App\Models\ScreeningResult;
use App\Models\Therapist;
use App\Models\TherapistAssignment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Data Access Layer – ReportDA. Figures for the NGO statistics tabs
 * (summary, weekly, monthly, detailed) and the NGO PDF report.
 * Every figure is counted from screening results; children are counted once,
 * using their latest result, where the label says "children".
 */
class ReportDA
{
    private const LEVELS = ['LOW', 'MEDIUM', 'HIGH'];

    /** All results with their test and child, oldest first. */
    private function results(): Collection
    {
        return ScreeningResult::with(['test', 'child'])->orderBy('reportDate')->orderBy('screeningResultID')->get();
    }

    /** Each child's latest result. */
    private function latestPerChild(Collection $results): Collection
    {
        return $results->sortByDesc(fn ($r) => $r->reportDate->format('YmdHis') . sprintf('%010d', $r->screeningResultID))
            ->unique('childID')->values();
    }

    public function summary(): array
    {
        $results = $this->results();
        $latest = $this->latestPerChild($results);
        $assigned = TherapistAssignment::whereNull('endedAt')->pluck('childID')->all();
        $atRiskLatest = $latest->whereIn('riskLevel', ['MEDIUM', 'HIGH']);
        $scores = $results->map(fn ($r) => $r->test?->totalScore)->filter(fn ($s) => $s !== null);

        return [
            'registeredChildren' => Child::count(),
            'registeredParents' => User::where('role', User::ROLE_PARENT)->count(),
            'childrenScreened' => $latest->count(),
            'totalScreenings' => $results->count(),
            'averageScore' => $scores->isEmpty() ? null : round($scores->avg(), 1),
            'thisMonth' => $results->filter(fn ($r) => $r->reportDate->isSameMonth(now()))->count(),
            'thisWeek' => $results->filter(fn ($r) => $r->reportDate->greaterThanOrEqualTo(now()->startOfWeek()))->count(),
            'latestByRisk' => collect(self::LEVELS)->mapWithKeys(fn ($l) => [$l => $latest->where('riskLevel', $l)->count()])->all(),
            'atRiskChildren' => $atRiskLatest->count(),
            'atRiskWithTherapist' => $atRiskLatest->whereIn('childID', $assigned)->count(),
            'atRiskWithoutTherapist' => $atRiskLatest->whereNotIn('childID', $assigned)->count(),
            'childrenWithTherapist' => count(array_unique($assigned)),
            'activeTherapists' => Therapist::where('isActive', true)->count(),
            'followUpsSent' => Notification::withTrashed()->where('type', Notification::TYPE_FOLLOW_UP)->count(),
            'remindersSent' => Notification::withTrashed()->whereNotNull('screeningResultID')->count(),
            'rescreenedChildren' => $results->groupBy('childID')->filter(fn ($g) => $g->count() > 1)->count(),
        ];
    }

    /**
     * Screenings per week (last $weeks weeks, Monday start) or per month
     * (last $months months), split by risk level, plus new parent accounts.
     */
    public function series(string $period, int $count): array
    {
        $results = $this->results();
        $parents = User::where('role', User::ROLE_PARENT)->get(['accRegistrationDetails']);
        $buckets = [];

        for ($i = $count - 1; $i >= 0; $i--) {
            if ($period === 'week') {
                $start = now()->startOfWeek()->subWeeks($i);
                $end = $start->copy()->endOfWeek();
                $label = $start->format('d M');
                $long = $start->format('d M') . ' – ' . $end->format('d M Y');
            } else {
                $start = now()->startOfMonth()->subMonthsNoOverflow($i);
                $end = $start->copy()->endOfMonth();
                $label = $start->format('M Y');
                $long = $start->format('F Y');
            }

            $in = $results->filter(fn ($r) => $r->reportDate->between($start, $end));
            $scores = $in->map(fn ($r) => $r->test?->totalScore)->filter(fn ($s) => $s !== null);

            $buckets[] = [
                'label' => $label,
                'longLabel' => $long,
                'start' => $start->toDateString(),
                'total' => $in->count(),
                'LOW' => $in->where('riskLevel', 'LOW')->count(),
                'MEDIUM' => $in->where('riskLevel', 'MEDIUM')->count(),
                'HIGH' => $in->where('riskLevel', 'HIGH')->count(),
                'children' => $in->pluck('childID')->unique()->count(),
                'averageScore' => $scores->isEmpty() ? null : round($scores->avg(), 1),
                'newParents' => $parents->filter(fn ($u) => $u->accRegistrationDetails && Carbon::parse($u->accRegistrationDetails)->between($start, $end))->count(),
            ];
        }

        return $buckets;
    }

    /** Breakdowns of each child's latest result. */
    public function detailed(): array
    {
        $results = $this->results();
        $latest = $this->latestPerChild($results);
        $assigned = TherapistAssignment::whereNull('endedAt')->with('therapist')->get()->keyBy('childID');

        $group = function (callable $key) use ($latest) {
            $out = [];
            foreach ($latest as $r) {
                $k = $key($r) ?: 'Not stated';
                $out[$k] ??= ['total' => 0, 'LOW' => 0, 'MEDIUM' => 0, 'HIGH' => 0];
                $out[$k]['total']++;
                $out[$k][$r->riskLevel]++;
            }
            ksort($out);

            return $out;
        };

        $histogram = array_fill(0, 21, 0);
        foreach ($results as $r) {
            $s = $r->test?->totalScore;
            if ($s !== null && $s >= 0 && $s <= 20) {
                $histogram[$s]++;
            }
        }

        $therapists = Therapist::withCount(['assignments as activeCases' => fn ($q) => $q->whereNull('endedAt')])->orderBy('fullName')->get()
            ->map(function ($t) use ($assigned, $latest) {
                $childIDs = $assigned->where('therapistID', $t->therapistID)->keys();
                $risks = $latest->whereIn('childID', $childIDs);

                return [
                    'name' => $t->fullName,
                    'specialisation' => $t->specialisation,
                    'active' => $t->isActive,
                    'cases' => $t->activeCases,
                    'max' => $t->maxCaseload,
                    'HIGH' => $risks->where('riskLevel', 'HIGH')->count(),
                    'MEDIUM' => $risks->where('riskLevel', 'MEDIUM')->count(),
                ];
            })->all();

        return [
            'byGender' => $group(fn ($r) => $r->child?->gender),
            'byAge' => $group(function ($r) {
                $age = (int) ($r->test?->childAgeInMonths ?? 0);

                return match (true) {
                    $age <= 20 => '18–20 months',
                    $age <= 22 => '21–22 months',
                    default => '23–24 months',
                };
            }),
            'byState' => $group(fn ($r) => $r->child?->state),
            'histogram' => $histogram,
            'therapists' => $therapists,
            'followUpCoverage' => [
                'atRisk' => $latest->whereIn('riskLevel', ['MEDIUM', 'HIGH'])->count(),
                'withTherapist' => $latest->whereIn('riskLevel', ['MEDIUM', 'HIGH'])->filter(fn ($r) => $assigned->has($r->childID))->count(),
            ],
        ];
    }

    // =====================================================================
    // Output design (Topic V): Summary, Exception and Detailed reports.
    // =====================================================================

    /** Group-by options of the Summary report (one line per group). */
    public const SUMMARY_GROUPS = [
        'week' => 'Week', 'month' => 'Month', 'gender' => 'Gender', 'age' => 'Age at screening', 'state' => 'State', 'therapist' => 'Therapist',
    ];

    /** Exception report groups, most urgent first. */
    public const EXCEPTIONS = [
        'HIGH_NO_THERAPIST' => ['High risk – no therapist assigned', 'Assign a therapist and contact the parent today.'],
        'MEDIUM_NO_THERAPIST' => ['Medium risk – no therapist assigned', 'Send a follow-up and consider assigning a therapist.'],
        'REMINDERS_DONE' => ['At risk – all reminders sent, not screened again', 'Call the parent: automatic reminders have stopped.'],
        'NOT_SCREENED' => ['Eligible now – never screened', 'Remind the parent to do the M-CHAT-R before the window closes.'],
    ];

    /**
     * Summary report: one line per group with a totals line.
     * Week / month lines count the screenings done in that period. Gender, age, state and
     * therapist lines count children by their latest result.
     */
    public function summaryGroups(string $by): array
    {
        $by = array_key_exists($by, self::SUMMARY_GROUPS) ? $by : 'month';
        $results = $this->results();

        if (in_array($by, ['week', 'month'], true)) {
            $series = $this->series($by, $by === 'week' ? 8 : 12);
            $rows = array_map(fn ($b) => [
                'group' => $b['longLabel'], 'screenings' => $b['total'], 'children' => $b['children'],
                'LOW' => $b['LOW'], 'MEDIUM' => $b['MEDIUM'], 'HIGH' => $b['HIGH'], 'average' => $b['averageScore'],
            ], array_reverse($series));                                   // newest first
            $from = Carbon::parse($series[0]['start']);
            $in = $results->filter(fn ($r) => $r->reportDate->greaterThanOrEqualTo($from));
            $scores = $in->map(fn ($r) => $r->test?->totalScore)->filter(fn ($v) => $v !== null);
            $totals = [
                'group' => 'TOTAL', 'screenings' => $in->count(), 'children' => $in->pluck('childID')->unique()->count(),
                'LOW' => $in->where('riskLevel', 'LOW')->count(), 'MEDIUM' => $in->where('riskLevel', 'MEDIUM')->count(),
                'HIGH' => $in->where('riskLevel', 'HIGH')->count(), 'average' => $scores->isEmpty() ? null : round($scores->avg(), 1),
            ];
            $basis = $by === 'week' ? 'Screenings done in each of the last 8 weeks (Monday to Sunday).' : 'Screenings done in each of the last 12 months.';
        } else {
            $latest = $this->latestPerChild($results);
            $assigned = TherapistAssignment::whereNull('endedAt')->with('therapist')->get()->keyBy('childID');
            $countByChild = $results->countBy('childID');
            $key = match ($by) {
                'gender' => fn ($r) => $r->child?->gender ?: 'Not stated',
                'state' => fn ($r) => $r->child?->state ?: 'Not stated',
                'therapist' => fn ($r) => $assigned->get($r->childID)?->therapist?->fullName ?? 'No therapist',
                default => function ($r) {
                    $age = (int) ($r->test?->childAgeInMonths ?? 0);

                    return match (true) {
                        $age <= 20 => '18–20 months',
                        $age <= 22 => '21–22 months',
                        default => '23–24 months',
                    };
                },
            };
            $rows = [];
            foreach ($latest->groupBy($key) as $group => $items) {
                $scores = $items->map(fn ($r) => $r->test?->totalScore)->filter(fn ($v) => $v !== null);
                $rows[] = [
                    'group' => (string) $group,
                    'screenings' => $items->sum(fn ($r) => $countByChild[$r->childID] ?? 0),
                    'children' => $items->count(),
                    'LOW' => $items->where('riskLevel', 'LOW')->count(),
                    'MEDIUM' => $items->where('riskLevel', 'MEDIUM')->count(),
                    'HIGH' => $items->where('riskLevel', 'HIGH')->count(),
                    'average' => $scores->isEmpty() ? null : round($scores->avg(), 1),
                ];
            }
            // Most at-risk group first ("No therapist" first for the therapist view).
            usort($rows, fn ($a, $b) => [$b['HIGH'] + $b['MEDIUM'], $b['children']] <=> [$a['HIGH'] + $a['MEDIUM'], $a['children']]);
            $scores = $latest->map(fn ($r) => $r->test?->totalScore)->filter(fn ($v) => $v !== null);
            $totals = [
                'group' => 'TOTAL', 'screenings' => $results->count(), 'children' => $latest->count(),
                'LOW' => $latest->where('riskLevel', 'LOW')->count(), 'MEDIUM' => $latest->where('riskLevel', 'MEDIUM')->count(),
                'HIGH' => $latest->where('riskLevel', 'HIGH')->count(), 'average' => $scores->isEmpty() ? null : round($scores->avg(), 1),
            ];
            $basis = 'Each screened child is counted once, by their latest result. Average = average latest score.';
        }

        $pct = fn ($r) => $r['children'] > 0 && ! in_array($by, ['week', 'month'], true)
            ? round(100 * ($r['MEDIUM'] + $r['HIGH']) / $r['children'])
            : ($r['screenings'] > 0 ? round(100 * ($r['MEDIUM'] + $r['HIGH']) / $r['screenings']) : 0);
        foreach ($rows as &$r) {
            $r['atRiskPct'] = $pct($r);
        }
        unset($r);
        $totals['atRiskPct'] = $pct($totals);

        return ['by' => $by, 'label' => self::SUMMARY_GROUPS[$by], 'basis' => $basis, 'rows' => $rows, 'totals' => $totals,
            'series' => in_array($by, ['week', 'month'], true) ? $series : []];
    }

    /**
     * Exception report: only children who need action, in priority groups.
     * Each child appears once, in the most urgent group that applies.
     */
    public function exceptions(): array
    {
        $rows = app(NgoChildDA::class)->search(['sort' => 'risk']);
        $max = (int) config('aesss.max_follow_ups', 3);
        $groups = array_map(fn ($g) => ['label' => $g[0], 'action' => $g[1], 'rows' => []], self::EXCEPTIONS);

        foreach ($rows as $r) {
            $atRisk = in_array($r->latestRisk, ['MEDIUM', 'HIGH'], true);
            $code = match (true) {
                $r->latestRisk === 'HIGH' && ! $r->therapist => 'HIGH_NO_THERAPIST',
                $r->latestRisk === 'MEDIUM' && ! $r->therapist => 'MEDIUM_NO_THERAPIST',
                $atRisk && (int) ($r->latestResult?->followUpCount ?? 0) >= $max => 'REMINDERS_DONE',
                $r->screeningCount === 0 && $r->eligible => 'NOT_SCREENED',
                default => null,
            };
            if ($code === null) {
                continue;
            }

            $detail = match ($code) {
                'REMINDERS_DONE' => (int) $r->latestResult->followUpCount . " of {$max} reminders sent",
                'NOT_SCREENED' => 'Window closes ' . $r->child->screeningEndDate()->format('d M Y') . ' (' . self::days((int) now()->startOfDay()->diffInDays($r->child->screeningEndDate()->startOfDay())) . ' left)',
                default => $r->latestDate ? 'Screened ' . self::days((int) $r->latestDate->copy()->startOfDay()->diffInDays(now()->startOfDay())) . ' ago' : '',
            };
            $groups[$code]['rows'][] = (object) [
                'child' => $r->child, 'parent' => $r->parent, 'ageInMonths' => $r->ageInMonths,
                'latestScore' => $r->latestScore, 'latestRisk' => $r->latestRisk, 'latestDate' => $r->latestDate,
                'therapist' => $r->therapist, 'detail' => $detail,
                'daysLeft' => $code === 'NOT_SCREENED' ? (int) now()->startOfDay()->diffInDays($r->child->screeningEndDate()->startOfDay()) : null,
            ];
        }
        // Never screened: the window that closes first comes first.
        usort($groups['NOT_SCREENED']['rows'], fn ($a, $b) => $a->daysLeft <=> $b->daysLeft);

        return $groups;
    }

    private static function days(int $n): string
    {
        return $n === 0 ? '0 days' : ($n === 1 ? '1 day' : "{$n} days");
    }

    /** Total children in the exception report, and per group. */
    public static function exceptionCounts(array $groups): array
    {
        $counts = array_map(fn ($g) => count($g['rows']), $groups);

        return ['total' => array_sum($counts)] + $counts;
    }

    /**
     * Detailed report: one line for every screening record, grouped by month
     * (control break) with a group footer per month and grand totals.
     * $filters: from, to (Y-m-d), risk (LOW/MEDIUM/HIGH).
     */
    public function detailedRecords(array $filters = []): array
    {
        $query = \App\Models\ScreeningTest::with(['child.parent', 'child.currentAssignment.therapist', 'result'])
            ->orderByDesc('dateTaken')->orderByDesc('testID');
        if (! empty($filters['from'])) {
            $query->where('dateTaken', '>=', Carbon::parse($filters['from'])->startOfDay());
        }
        if (! empty($filters['to'])) {
            $query->where('dateTaken', '<=', Carbon::parse($filters['to'])->endOfDay());
        }
        $tests = $query->get();
        if (! empty($filters['risk']) && in_array($filters['risk'], self::LEVELS, true)) {
            $tests = $tests->filter(fn ($t) => ($t->result?->riskLevel ?? $t->riskLevel) === $filters['risk'])->values();
        }

        $foot = function ($items) {
            $risk = fn ($l) => $items->filter(fn ($t) => ($t->result?->riskLevel ?? $t->riskLevel) === $l)->count();

            return [
                'screenings' => $items->count(),
                'children' => $items->pluck('childID')->unique()->count(),
                'average' => $items->isEmpty() ? null : round($items->avg('totalScore'), 1),
                'LOW' => $risk('LOW'), 'MEDIUM' => $risk('MEDIUM'), 'HIGH' => $risk('HIGH'),
            ];
        };

        $groups = [];
        foreach ($tests->groupBy(fn ($t) => $t->dateTaken->format('Y-m')) as $month => $items) {
            $groups[$month] = ['label' => Carbon::parse($month . '-01')->format('F Y'), 'rows' => $items->values(), 'footer' => $foot($items)];
        }

        return ['groups' => $groups, 'totals' => $foot($tests), 'filters' => $filters];
    }
}
