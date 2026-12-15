<?php

namespace App\Http\Controllers;

use App\DataAccess\ScreeningResultDA;
use App\Models\ScreeningTest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Domain Layer – <<controller>> AnalyticsController (P004 Metrics Signals, UC07)
 *
 * Runs behind jwt:NGO_STAFF. Method names follow Table 4.18.
 * Displays screening statistics and children with the latest MEDIUM or HIGH risk.
 */
class AnalyticsController extends Controller
{
    public const LOAD_ERROR = 'The screening statistics could not be retrieved. Please try again later.';
    public const NO_RECORDS = 'No screening records are available yet.';

    public function __construct(private ScreeningResultDA $resultDA)
    {
    }

    /** NGO Dashboard (Figure 6.2.4.3). */
    public function showDashboard(): View
    {
        return view('ngo.dashboard');
    }

    /** AnalyticsView (Figures 6.2.4.4–6.2.4.5). */
    public function viewStatistics(): View
    {
        try {
            $report = $this->generateAnalyticsReport();

            // New feature: retrieve children with the latest MEDIUM or HIGH result.
            $atRiskResults = $this->resultDA->findLatestMediumOrHighResults();

        } catch (\Throwable $e) {
            Log::error('Analytics report failed', ['error' => $e->getMessage()]);

            return view('ngo.statistics', [
                'report' => null,
                'atRiskResults' => collect(),
                'error' => self::LOAD_ERROR,
            ]);
        }

        return view('ngo.statistics', [
            'report' => $report,
            'atRiskResults' => $atRiskResults,
            'error' => null,
        ]);
    }


    /** Number of different children with at least one screening result. */
    public function getTotalChildrenScreened(Collection $results): int
    {
        return $results->pluck('childID')->unique()->count();
    }

    /** Number of results with the given risk level. */
    public function calculateRiskCount(Collection $results, string $riskLevel): int
    {
        $riskCount = 0;
        foreach ($results as $result) {
            if ($result->riskLevel === $riskLevel) {
                $riskCount++;
            }
        }

        return $riskCount;
    }

    /** Totals and the risk distribution. */
    public function generateAnalyticsReport(): array
    {
        $results = $this->resultDA->findAll()->toBase();
        $total = $results->count();

        $distribution = [];
        foreach ([ScreeningTest::LOW, ScreeningTest::MEDIUM, ScreeningTest::HIGH] as $level) {
            $count = $this->calculateRiskCount($results, $level);
            $distribution[$level] = [
                'count' => $count,
                'percent' => $total > 0 ? (int) round($count * 100 / $total) : 0,
            ];
        }

        return [
            'childrenScreened' => $this->getTotalChildrenScreened($results),
            'totalResults' => $total,
            'mediumOrHigh' => $distribution[ScreeningTest::MEDIUM]['count'] + $distribution[ScreeningTest::HIGH]['count'],
            'distribution' => $distribution,
        ];
    }
}
