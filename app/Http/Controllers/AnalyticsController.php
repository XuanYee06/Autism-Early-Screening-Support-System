<?php

namespace App\Http\Controllers;

use App\DataAccess\ReportDA;
use App\DataAccess\ScreeningResultDA;
use App\Models\ScreeningTest;
use Illuminate\Http\Request;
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

    /** The three report types of output design (Topic V): Summary, Exception, Detailed. */
    public const TABS = ['summary' => 'Summary report', 'exception' => 'Exception report', 'detailed' => 'Detailed report'];

    public const TAB_PURPOSE = [
        'summary' => 'One line per group, with totals, for making decisions.',
        'exception' => 'Only the children who need action now, most urgent first.',
        'detailed' => 'One line for every screening record, grouped by month.',
    ];

    public function __construct(private ScreeningResultDA $resultDA, private ?ReportDA $reportDA = null)
    {
        $this->reportDA ??= new ReportDA();
    }

    /** NGO Dashboard (Figure 6.2.4.3), with key figures and recent screenings. */
    public function showDashboard(): View
    {
        try {
            $overview = $this->reportDA->summary();
            $trend = $this->reportDA->series('week', 8);
        } catch (\Throwable $e) {
            $overview = null;
            $trend = [];
        }

        return view('ngo.dashboard', [
            'overview' => $overview,
            'trend' => $trend,
            'recent' => \App\Models\ScreeningResult::with(['child', 'test'])->orderByDesc('reportDate')->orderByDesc('screeningResultID')->limit(6)->get(),
        ]);
    }

    /**
     * AnalyticsView (Figures 6.2.4.4–6.2.4.5), organised as the three report types:
     * ?tab=summary&group=week|month|gender|age|state|therapist, ?tab=exception, ?tab=detailed&from=&to=&risk=.
     * The old ?tab=weekly / ?tab=monthly links open the Summary report by week / month.
     */
    public function viewStatistics(?Request $request = null): View
    {
        $request ??= request();
        $tab = (string) $request->query('tab', 'summary');
        $group = (string) $request->query('group', 'month');
        if (in_array($tab, ['weekly', 'monthly'], true)) {
            [$tab, $group] = ['summary', $tab === 'weekly' ? 'week' : 'month'];
        }
        $tab = array_key_exists($tab, self::TABS) ? $tab : 'summary';
        $group = array_key_exists($group, ReportDA::SUMMARY_GROUPS) ? $group : 'month';

        try {
            $overview = $this->reportDA->summary();
            $exceptions = $this->reportDA->exceptions();
            $data = [
                'tab' => $tab,
                'group' => $group,
                'overview' => $overview,
                'exceptions' => $exceptions,
                'exceptionCounts' => ReportDA::exceptionCounts($exceptions),
                'report' => $this->generateAnalyticsReport(),
                'error' => null,
            ];
            if ($tab === 'summary') {
                $data['summary'] = $this->reportDA->summaryGroups($group);
                $data['detailed'] = $this->reportDA->detailed();          // score distribution and follow-up coverage
            }
            if ($tab === 'detailed') {
                $data['records'] = $this->reportDA->detailedRecords($request->only(['from', 'to', 'risk']));
            }
        } catch (\Throwable $e) {
            Log::error('Analytics report failed', ['error' => $e->getMessage()]);
            $data = ['tab' => $tab, 'group' => $group, 'report' => null, 'error' => self::LOAD_ERROR];
        }

        return view('ngo.statistics', $data);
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
