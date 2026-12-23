<?php

namespace App\DataAccess;

use App\Models\Child;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Data Access Layer – NgoChildDA. The NGO's view of all registered children
 * with their latest screening result, number of screenings and therapist.
 * Search, filter and sort are done here so the NGO list and the Excel export
 * show exactly the same children.
 */
class NgoChildDA
{
    public const SORTS = [
        'name_asc' => 'Name (A–Z)',
        'name_desc' => 'Name (Z–A)',
        'age_asc' => 'Age (youngest first)',
        'age_desc' => 'Age (oldest first)',
        'risk' => 'Risk (high first)',
        'score_desc' => 'Latest score (highest first)',
        'recent' => 'Latest screening (newest first)',
        'oldest' => 'Latest screening (oldest first)',
    ];

    public const RISK_FILTERS = [
        'AT_RISK' => 'High or medium risk',
        'HIGH' => 'High risk',
        'MEDIUM' => 'Medium risk',
        'LOW' => 'Low risk',
        'NONE' => 'Not screened yet',
    ];

    public const AGE_FILTERS = [
        'under' => 'Under 18 months',
        'eligible' => '18–24 months (eligible)',
        'over' => 'Over 24 months',
    ];

    private const RISK_ORDER = ['HIGH' => 0, 'MEDIUM' => 1, 'LOW' => 2];

    /**
     * One row per child: child, parent, ageInMonths, latestResult, latestTest,
     * screeningCount, therapist. $filters: q, risk, age, therapist, gender, sort.
     */
    public function search(array $filters = []): Collection
    {
        $children = Child::with([
            'parent',
            'currentAssignment.therapist',
            'screeningResults' => fn ($q) => $q->orderByDesc('reportDate')->orderByDesc('screeningResultID'),
            'screeningResults.test',
        ])->get();

        $rows = $children->map(function (Child $child) {
            $latest = $child->screeningResults->first();

            return (object) [
                'child' => $child,
                'parent' => $child->parent,
                'ageInMonths' => $child->getAgeInMonths(),
                'eligible' => $child->isEligibleForScreening(),
                'latestResult' => $latest,
                'latestTest' => $latest?->test,
                'latestRisk' => $latest?->riskLevel,
                'latestScore' => $latest?->test?->totalScore,
                'latestDate' => $latest?->reportDate,
                'screeningCount' => $child->screeningResults->count(),
                'therapist' => $child->currentAssignment?->therapist,
            ];
        });

        // ---- search
        $q = mb_strtolower(trim((string) ($filters['q'] ?? '')));
        if ($q !== '') {
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower($r->child->Cname), $q)
                || str_contains(mb_strtolower((string) $r->child->childIC), $q)
                || str_contains(preg_replace('/\D/', '', (string) $r->child->childIC), preg_replace('/\D/', '', $q) ?: '#')
                || str_contains(mb_strtolower((string) $r->parent?->Pname), $q)
                || str_contains(mb_strtolower((string) $r->parent?->email), $q));
        }

        // ---- filters
        $risk = $filters['risk'] ?? '';
        if ($risk === 'AT_RISK') {
            $rows = $rows->filter(fn ($r) => in_array($r->latestRisk, ['HIGH', 'MEDIUM'], true));
        } elseif ($risk === 'NONE') {
            $rows = $rows->filter(fn ($r) => $r->latestRisk === null);
        } elseif (in_array($risk, ['HIGH', 'MEDIUM', 'LOW'], true)) {
            $rows = $rows->filter(fn ($r) => $r->latestRisk === $risk);
        }

        $min = (int) config('aesss.mchat_min_months');
        $max = (int) config('aesss.mchat_max_months');
        $rows = match ($filters['age'] ?? '') {
            'under' => $rows->filter(fn ($r) => $r->ageInMonths < $min),
            'eligible' => $rows->filter(fn ($r) => $r->ageInMonths >= $min && $r->ageInMonths <= $max),
            'over' => $rows->filter(fn ($r) => $r->ageInMonths > $max),
            default => $rows,
        };

        $therapist = (string) ($filters['therapist'] ?? '');
        if ($therapist === 'none') {
            $rows = $rows->filter(fn ($r) => $r->therapist === null);
        } elseif ($therapist !== '' && ctype_digit($therapist)) {
            $rows = $rows->filter(fn ($r) => (int) $r->therapist?->therapistID === (int) $therapist);
        }

        if (in_array($filters['gender'] ?? '', ['Male', 'Female'], true)) {
            $rows = $rows->filter(fn ($r) => $r->child->gender === $filters['gender']);
        }

        // ---- sort
        $rows = match ($filters['sort'] ?? 'name_asc') {
            'name_desc' => $rows->sortByDesc(fn ($r) => mb_strtolower($r->child->Cname)),
            'age_asc' => $rows->sortBy(fn ($r) => sprintf('%05d|%s', $r->ageInMonths, mb_strtolower($r->child->Cname))),
            'age_desc' => $rows->sortByDesc(fn ($r) => sprintf('%05d|%s', $r->ageInMonths, mb_strtolower($r->child->Cname))),
            'risk' => $rows->sortBy(fn ($r) => sprintf('%d|%03d|%s', self::RISK_ORDER[$r->latestRisk] ?? 9, 999 - (int) $r->latestScore, mb_strtolower($r->child->Cname))),
            'score_desc' => $rows->sortByDesc(fn ($r) => sprintf('%03d|%s', ($r->latestScore ?? -1) + 1, $r->latestDate?->format('YmdHis') ?? '')),
            'recent' => $rows->sortByDesc(fn ($r) => $r->latestDate?->format('YmdHis') ?? '0'),
            // Children screened longest ago first (never screened at the end): who is due for a re-check.
            'oldest' => $rows->sortBy(fn ($r) => $r->latestDate?->format('YmdHis') ?? '99999999999999'),
            default => $rows->sortBy(fn ($r) => mb_strtolower($r->child->Cname)),
        };

        return $rows->values();
    }

    /** search() split into pages, keeping the filters in the page links. */
    public function paginate(array $filters, int $perPage, int $page, string $path): LengthAwarePaginator
    {
        $rows = $this->search($filters);

        return new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $path, 'query' => array_filter($filters, fn ($v) => $v !== null && $v !== '')]
        );
    }

    /** One child with everything the NGO record page shows. */
    public function findForRecord(int $childID): ?Child
    {
        return Child::with([
            'parent',
            'nextOfKin',
            'currentAssignment.therapist',
            'screeningTests' => fn ($q) => $q->orderByDesc('dateTaken')->orderByDesc('testID'),
            'screeningTests.result',
        ])->find($childID);
    }
}
