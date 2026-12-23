<?php

namespace App\Http\Controllers;

use App\DataAccess\NgoChildDA;
use App\DataAccess\ReportDA;
use App\DataAccess\TherapistDA;
use App\Models\ScreeningTest;
use App\Models\User;
use App\Support\ReportPdf;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * NGO Admin Portal – exports and reports.
 *  - exportExcel(): one Excel workbook (Summary, Children, Screenings, Therapists).
 *    The Children sheet follows the search / filters of the children list.
 *  - downloadReport(): the NGO PDF report (summary, weekly, monthly or detailed).
 * Runs behind jwt:NGO_STAFF.
 */
class NgoReportController extends Controller
{
    public const PERIODS = [
        'summary' => 'Summary report', 'weekly' => 'Summary report - weekly', 'monthly' => 'Summary report - monthly',
        'exception' => 'Exception report', 'detailed' => 'Detailed report',
    ];

    public function __construct(private ReportDA $reportDA, private NgoChildDA $childDA, private TherapistDA $therapistDA)
    {
    }

    /**
     * Excel export of all analytics, laid out like the reports (Topic V output design):
     * Summary (priority order) → Summary by week / month / gender / age / state / therapist (one line per
     * group + TOTAL) → Score distribution → Exception report (groups + subtotals) → Detailed report
     * (every screening, month control breaks + subtotals + grand total) → Screenings (plain list for
     * sorting / filtering) → Children (follows the Children Records filters) → Therapists.
     */
    public function exportExcel(Request $request): Response
    {
        $filters = array_filter($request->only(['q', 'risk', 'age', 'therapist', 'gender', 'sort']), fn ($v) => $v !== null && $v !== '');
        $rows = $this->childDA->search($filters);
        $summary = $this->reportDA->summary();
        $exceptions = $this->reportDA->exceptions();
        $exCounts = ReportDA::exceptionCounts($exceptions);
        /** @var User $staff */
        $staff = $request->attributes->get('authUser');
        $by = (string) ($staff?->Sname ?: $staff?->email);
        $stampLong = now()->format('d M Y, h:i A');
        $sub = fn (string $extra = '') => array_values(array_filter(["Generated {$stampLong} by {$by}", $extra]));
        $S = fn ($style, $cells) => SimpleXlsx::styled($style, $cells);
        $riskLabel = fn ($r) => ['LOW' => 'Low risk', 'MEDIUM' => 'Medium risk', 'HIGH' => 'High risk'][$r] ?? (string) $r;
        $screened = max(1, $summary['childrenScreened']);

        $xlsx = new SimpleXlsx();

        // 1. Summary – highest priority first.
        $lines = [$S('section', ['1. Children who need action now (Exception report)'])];
        foreach (ReportDA::EXCEPTIONS as $code => [$label, $action]) {
            $lines[] = [$label, $exCounts[$code], $action];
        }
        $lines[] = $S('total', ['Total children who need action', $exCounts['total'], '']);
        $lines[] = [];
        $lines[] = $S('section', ['2. Latest risk of screened children']);
        foreach (['HIGH' => 'High risk', 'MEDIUM' => 'Medium risk', 'LOW' => 'Low risk'] as $l => $label) {
            $lines[] = ["Children at {$label}", $summary['latestByRisk'][$l], round(100 * $summary['latestByRisk'][$l] / $screened) . '% of screened children'];
        }
        $lines[] = $S('total', ['Children screened', $summary['childrenScreened'], '100%']);
        $lines[] = [];
        $lines[] = $S('section', ['3. Supporting figures']);
        foreach ([
            ['Children registered', $summary['registeredChildren'], ''],
            ['Parents registered', $summary['registeredParents'], ''],
            ['Screenings done (all)', $summary['totalScreenings'], 'Includes repeat screenings'],
            ['Average score', $summary['averageScore'] ?? '', 'All screenings, 0–20'],
            ['Screenings this week', $summary['thisWeek'], ''],
            ['Screenings this month', $summary['thisMonth'], ''],
            ['At-risk children with a therapist', $summary['atRiskWithTherapist'], 'of ' . $summary['atRiskChildren'] . ' at-risk children'],
            ['Children screened more than once', $summary['rescreenedChildren'], ''],
            ['Active therapists', $summary['activeTherapists'], ''],
            ['Automatic reminders sent', $summary['remindersSent'], ''],
            ['NGO follow-ups sent', $summary['followUpsSent'], ''],
        ] as $line) {
            $lines[] = $line;
        }
        $xlsx->addSheet('Summary', ['Measure', 'Value', 'Notes'], $lines, [
            'title' => 'AESSS – NGO Screening Analytics: Summary',
            'subtitle' => $sub('Children are counted once, by their latest screening result, unless stated otherwise.'),
            'notes' => ['M-CHAT-R results are early screening information only and are not a medical diagnosis.'],
        ]);

        // 2. Summary report: one sheet per grouping, one line per group + TOTAL.
        foreach (ReportDA::SUMMARY_GROUPS as $key => $label) {
            $g = $this->reportDA->summaryGroups($key);
            $line = fn ($r) => [$r['group'], $r['screenings'], $r['children'], $r['HIGH'], $r['MEDIUM'], $r['LOW'], $r['atRiskPct'] / 100, $r['average'] ?? ''];
            $data = array_map($line, $g['rows']);
            $data[] = $S('total', $line($g['totals']));
            $xlsx->addSheet('Summary by ' . strtolower($label === 'Age at screening' ? 'age' : $label),
                [$label, 'Screenings', 'Children', 'High', 'Medium', 'Low', 'At risk %', 'Average score'], $data, [
                    'title' => 'Summary report by ' . strtolower($label),
                    'subtitle' => $sub($g['basis']),
                    'percent' => [6], 'decimal' => [7],
                ]);
        }

        // 3. Score distribution.
        [$lowMax, $mediumMax] = \App\Models\ScreeningTest::cutOffs();
        $hist = $this->reportDA->detailed()['histogram'];
        $all = max(1, array_sum($hist));
        $data = [];
        foreach ([['Low', 0, $lowMax], ['Medium', $lowMax + 1, $mediumMax], ['High', $mediumMax + 1, 20]] as [$band, $from, $to]) {
            $data[] = $S('group', ["{$band} risk (score {$from}–{$to})"]);
            for ($sc = $from; $sc <= $to; $sc++) {
                $data[] = [$sc, $band, $hist[$sc], $hist[$sc] / $all];
            }
            $n = array_sum(array_slice($hist, $from, $to - $from + 1));
            $data[] = $S('total', ["{$band} subtotal", '', $n, $n / $all]);
        }
        $data[] = $S('total', ['GRAND TOTAL', '', array_sum($hist), 1.0]);
        $xlsx->addSheet('Score distribution', ['Score', 'Risk band', 'Screenings', 'Share'], $data, [
            'title' => 'Score distribution (all screenings)', 'subtitle' => $sub(), 'percent' => [3],
        ]);

        // 4. Exception report: one group per reason (control break), subtotal per group, grand total.
        $data = [];
        foreach ($exceptions as $code => $g) {
            $data[] = $S('group', [$g['label'] . '  –  Action: ' . $g['action']]);
            foreach ($g['rows'] as $r) {
                $data[] = [$r->child->Cname, (int) $r->ageInMonths, (string) $r->parent?->parentCode, (string) $r->parent?->Pname, (string) $r->parent?->phoneNo,
                    $r->latestRisk ? $riskLabel($r->latestRisk) : 'Not screened', $r->latestScore === null ? '' : (int) $r->latestScore,
                    $r->latestDate?->format('Y-m-d') ?? '', $r->detail, (string) $r->therapist?->fullName];
            }
            $data[] = $S('total', ['Subtotal', count($g['rows'])]);
        }
        $data[] = $S('total', ['GRAND TOTAL – children who need action', $exCounts['total']]);
        $xlsx->addSheet('Exception report', ['Child', 'Age (months)', 'Parent ID', 'Parent', 'Parent phone', 'Latest risk', 'Latest score', 'Latest screening', 'Details', 'Therapist'], $data, [
            'title' => 'Exception report – children who need action', 'subtitle' => $sub('Each child appears once, in the most urgent group that applies.'),
        ]);

        // 5. Detailed report: every screening record, grouped by month, subtotals and grand total.
        $records = $this->reportDA->detailedRecords();
        $foot = fn ($label, $f) => [$label, '', '', '', '', '', '', $f['screenings'] . ' screenings, ' . $f['children'] . ' children', $f['average'] ?? '', "High {$f['HIGH']} · Medium {$f['MEDIUM']} · Low {$f['LOW']}", '', ''];
        $data = [];
        foreach ($records['groups'] as $g) {
            $data[] = $S('group', [$g['label']]);
            foreach ($g['rows'] as $t) {
                $data[] = [$t->dateTaken->format('Y-m-d'), (string) $t->child?->Cname, (string) $t->child?->childIC, (string) $t->child?->parent?->parentCode,
                    (string) $t->child?->parent?->Pname, (int) $t->childAgeInMonths, (string) $t->childGender, (string) $t->child?->state,
                    (int) $t->totalScore, $riskLabel($t->result?->riskLevel ?? $t->riskLevel), (int) ($t->result?->followUpCount ?? 0),
                    (string) $t->child?->currentAssignment?->therapist?->fullName];
            }
            $data[] = $S('total', $foot($g['label'] . ' subtotal', $g['footer']));
        }
        $data[] = $S('total', $foot('GRAND TOTAL', $records['totals']));
        $xlsx->addSheet('Detailed report', ['Date', 'Child', 'MyKid number', 'Parent ID', 'Parent', 'Age (months)', 'Gender', 'State', 'Score', 'Risk', 'Reminders sent', 'Therapist'], $data, [
            'title' => 'Detailed report – every screening record', 'subtitle' => $sub('Grouped by month (newest first), with a subtotal line per month.'), 'decimal' => [8],
        ]);

        // 6. Plain screening list for sorting and filtering in Excel.
        $tests = ScreeningTest::with(['child.parent', 'result'])->orderByDesc('dateTaken')->get();
        $xlsx->addSheet('Screenings', [
            'Test ID', 'Date', 'Month', 'Child', 'MyKid number', 'Age at test (months)', 'Gender', 'Parent ID', 'Parent', 'Score', 'Questions', 'Risk', 'Reminders sent',
        ], $tests->map(fn ($t) => [
            (int) $t->testID, $t->dateTaken->format('Y-m-d H:i'), $t->dateTaken->format('Y-m'), (string) $t->child?->Cname, (string) $t->child?->childIC,
            (int) $t->childAgeInMonths, $t->childGender, (string) $t->child?->parent?->parentCode, (string) $t->child?->parent?->Pname, (int) $t->totalScore,
            $t->getQuestionCount() ?: 20, $riskLabel($t->result?->riskLevel ?? $t->riskLevel), (int) ($t->result?->followUpCount ?? 0),
        ])->all(), ['title' => 'All screenings (use the filter buttons to sort and filter)', 'subtitle' => $sub(), 'filter' => true]);

        // 7. Children (follows the Children Records search / filters) and therapists.
        $xlsx->addSheet('Children', [
            'Child ID', 'Child name', 'MyKid number', 'Gender', 'Date of birth', 'Age (months)', 'Eligible for screening',
            'State', 'Parent ID', 'Parent', 'Parent email', 'Parent phone', 'Screenings', 'Latest screening', 'Latest score', 'Latest risk', 'Therapist',
        ], $rows->map(fn ($r) => [
            (int) $r->child->childID, $r->child->Cname, $r->child->childIC, $r->child->gender, $r->child->DOB->format('Y-m-d'),
            (int) $r->ageInMonths, $r->eligible ? 'Yes' : 'No', (string) $r->child->state,
            (string) $r->parent?->parentCode, (string) $r->parent?->Pname, (string) $r->parent?->email, (string) $r->parent?->phoneNo,
            (int) $r->screeningCount, $r->latestDate?->format('Y-m-d H:i') ?? '', $r->latestScore === null ? '' : (int) $r->latestScore,
            $r->latestRisk ? $riskLabel($r->latestRisk) : 'Not screened', (string) $r->therapist?->fullName,
        ])->all(), ['title' => 'Children', 'subtitle' => $sub($filters ? 'Filters: ' . http_build_query($filters) : 'All children'), 'filter' => true]);

        $xlsx->addSheet('Therapists', ['Therapist', 'Specialisation', 'Email', 'Phone', 'Centre', 'Children tracked', 'Caseload limit', 'Caseload used', 'Status'],
            $this->therapistDA->findAll()->map(fn ($t) => [
                $t->fullName, $t->specialisation, (string) $t->email, (string) $t->phoneNo, (string) $t->centre,
                (int) $t->activeCases, (int) $t->maxCaseload, $t->maxCaseload ? $t->activeCases / $t->maxCaseload : 0, $t->isActive ? 'Active' : 'Inactive',
            ])->all(), ['title' => 'Therapists', 'subtitle' => $sub(), 'percent' => [7], 'filter' => true]);

        $stamp = now()->format('Y-m-d');
        if (SimpleXlsx::zipAvailable()) {
            return response($xlsx->output(), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => "attachment; filename=\"AESSS_NGO_Analytics_{$stamp}.xlsx\"",
            ]);
        }

        // PHP zip extension is off: Excel can still open this CSV (Summary sheet only).
        return response($xlsx->toCsv(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"AESSS_NGO_Analytics_{$stamp}.csv\"",
        ]);
    }

    /** PDF of one report: summary / weekly / monthly (Summary report), exception, or detailed (?from=&to=&risk=). */
    public function downloadReport(Request $request): Response
    {
        $period = array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : 'summary';
        /** @var User $staff */
        $staff = $request->attributes->get('authUser');
        $name = (string) ($staff->Sname ?: $staff->email);

        $pdf = match ($period) {
            'exception' => (function () use ($name) {
                $groups = $this->reportDA->exceptions();

                return ReportPdf::exceptionReport($groups, ReportDA::exceptionCounts($groups), $name);
            })(),
            'detailed' => ReportPdf::detailedReport($this->reportDA->detailedRecords($request->only(['from', 'to', 'risk'])), $name),
            default => ReportPdf::summaryReport(
                $period,
                $this->reportDA->summary(),
                ReportDA::exceptionCounts($this->reportDA->exceptions()),
                array_map(fn ($by) => $this->reportDA->summaryGroups($by), match ($period) {
                    'weekly' => ['week', 'therapist'],
                    'monthly' => ['month', 'therapist'],
                    default => ['month', 'gender', 'age', 'state', 'therapist'],
                }),
                $name
            ),
        };

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="AESSS_NGO_' . ucfirst($period) . '_Report_' . now()->format('Y-m-d') . '.pdf"',
        ]);
    }
}
