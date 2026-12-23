<?php

namespace App\Http\Controllers;

use App\Models\ScreeningTest;
use App\Models\User;
use App\Support\ReportPdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Parent Portal – screening reports. After a screening the parent can view the
 * full report (score, risk, next steps, every answer) and download it as a PDF.
 * Runs behind jwt:PARENT; a parent only sees reports of their own children.
 */
class ParentReportController extends Controller
{
    /** "My Reports": every screening of the parent's children, newest first. */
    public function listReports(Request $request): View
    {
        $all = ScreeningTest::with(['child', 'result'])
            ->where('parentID', $this->parentID($request))
            ->orderByDesc('dateTaken')
            ->orderByDesc('testID')
            ->get();

        // Optional child filter (parents with more than one child).
        $childFilter = (int) $request->query('child', 0);
        $tests = $childFilter > 0 ? $all->where('childID', $childFilter)->values() : $all;

        return view('reports.index', [
            'myChildren' => \App\Models\Child::where('parentID', $this->parentID($request))->orderBy('CFName')->get(),
            'tests' => $tests,
            'children' => $all->pluck('child')->filter()->unique('childID')->values(),
            'childFilter' => $childFilter,
            'countsByChild' => $all->countBy('childID'),
        ]);
    }

    public function showReport(Request $request, int $testID): View
    {
        $test = $this->ownTest($request, $testID);

        return view('reports.show', [
            'test' => $test,
            'result' => $test->result,
            'child' => $test->child,
            'therapist' => $test->child?->currentAssignment?->therapist,
            'history' => ScreeningTest::with('result')->where('childID', $test->childID)->orderBy('dateTaken')->get(),
        ]);
    }

    public function downloadReport(Request $request, int $testID): Response
    {
        $test = $this->ownTest($request, $testID);
        $therapist = $test->child?->currentAssignment?->therapist;
        $line = $therapist ? "Your child's therapist: {$therapist->fullName} ({$therapist->specialisation})"
            . ($therapist->phoneNo ? ", tel. {$therapist->phoneNo}" : '') . ($therapist->email ? ", {$therapist->email}" : '') : null;

        $name = 'MCHAT-R_Report_' . Str::slug($test->child?->Cname ?? 'child', '_') . '_' . $test->dateTaken->format('Y-m-d') . '.pdf';

        return response(ReportPdf::screeningReport($test, $line), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    /**
     * Compare two screenings of the same child: scores, risk levels and which
     * answers changed. ?child=ID&a=olderTestID&b=newerTestID (defaults: the latest two).
     */
    public function compareReports(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $parentID = $this->parentID($request);
        $all = ScreeningTest::with(['child', 'result'])->where('parentID', $parentID)
            ->orderByDesc('dateTaken')->orderByDesc('testID')->get();
        $byChild = $all->groupBy('childID')->filter(fn ($tests) => $tests->count() > 1);

        if ($byChild->isEmpty()) {
            return redirect()->route('reports.index')->withErrors(['child' => __('You need at least two screenings of the same child to compare results.')]);
        }

        $childID = (int) $request->query('child', 0);
        if (! $byChild->has($childID)) {
            $childID = (int) $byChild->keys()->first();
        }
        $tests = $byChild->get($childID)->values();         // newest first

        $b = $tests->firstWhere('testID', (int) $request->query('b')) ?? $tests[0];
        $a = $tests->firstWhere('testID', (int) $request->query('a'));
        if ($a === null || $a->testID === $b->testID) {
            // The screening just before B (or the newest other one).
            $a = $tests->first(fn ($t) => $t->dateTaken < $b->dateTaken || ($t->dateTaken == $b->dateTaken && $t->testID < $b->testID))
                ?? $tests->first(fn ($t) => $t->testID !== $b->testID);
        }
        // Always show the older screening on the left.
        if ($a->dateTaken > $b->dateTaken) {
            [$a, $b] = [$b, $a];
        }

        $rowsA = collect($a->answerRows())->keyBy('number');
        $rowsB = collect($b->answerRows())->keyBy('number');
        $numbers = $rowsA->keys()->merge($rowsB->keys())->unique()->sort()->values();
        $rows = $numbers->map(function ($n) use ($rowsA, $rowsB) {
            $ra = $rowsA->get($n);
            $rb = $rowsB->get($n);
            $riskA = (bool) ($ra['isAtRisk'] ?? false);
            $riskB = (bool) ($rb['isAtRisk'] ?? false);

            return (object) [
                'number' => $n,
                'question' => $rb['question'] ?? $ra['question'] ?? '',
                'answerA' => $ra['answer'] ?? null,
                'answerB' => $rb['answer'] ?? null,
                'riskA' => $riskA,
                'riskB' => $riskB,
                'status' => match (true) {
                    $riskA && ! $riskB => 'better',
                    ! $riskA && $riskB => 'worse',
                    $riskA && $riskB => 'same_risk',
                    default => 'same_ok',
                },
            ];
        });

        return view('reports.compare', [
            'child' => $b->child,
            'children' => $byChild->map(fn ($t) => $t->first()->child)->values(),
            'tests' => $tests,
            'a' => $a,
            'b' => $b,
            'rows' => $rows,
        ]);
    }

    /**
     * Download every screening record of one child with the distribution details
     * (risk levels, score bands, answers per question): ?format=pdf (default) or xlsx.
     */
    public function downloadChildRecords(Request $request, int $childID): Response
    {
        $child = \App\Models\Child::with(['parent', 'currentAssignment.therapist'])->find($childID);
        abort_if($child === null || (int) $child->parentID !== $this->parentID($request), 404);

        $h = \App\Support\ChildHistory::build($child);
        $base = 'Screening_Records_' . Str::slug($child->Cname, '_') . '_' . now()->format('Y-m-d');

        if ($request->query('format') !== 'xlsx') {
            return response(\App\Support\ReportPdf::childHistory($h), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "attachment; filename=\"{$base}.pdf\"",
            ]);
        }

        $xlsx = $this->childRecordsWorkbook($h);
        if (! \App\Support\SimpleXlsx::zipAvailable()) {
            return response($xlsx->toCsv(), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"{$base}.csv\""]);
        }

        return response($xlsx->output(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$base}.xlsx\"",
        ]);
    }

    private function childRecordsWorkbook(array $h): \App\Support\SimpleXlsx
    {
        $child = $h['child'];
        $sum = $h['summary'];
        $labels = ['LOW' => 'Low risk', 'MEDIUM' => 'Medium risk', 'HIGH' => 'High risk'];
        $S = fn ($style, $cells) => \App\Support\SimpleXlsx::styled($style, $cells);
        $sub = ['Generated ' . now()->format('d M Y, h:i A') . ' from AESSS', 'M-CHAT-R results are early screening information only and are not a medical diagnosis.'];
        $therapist = $child->currentAssignment?->therapist;
        $xlsx = new \App\Support\SimpleXlsx();

        $latest = $sum['latest'];
        $xlsx->addSheet('Summary', ['Item', 'Value'], [
            $S('section', ['Child']),
            ['Child', $child->Cname],
            ['MyKid number', $child->childIC],
            ['Date of birth', $child->DOB->format('Y-m-d')],
            ['Age now (months)', $child->getAgeInMonths()],
            ['Parent', (string) $child->parent?->Pname],
            ['Parent ID', (string) $child->parent?->parentCode],
            ['Therapist', $therapist ? $therapist->fullName . ' (' . $therapist->specialisation . ')' : 'Not assigned'],
            [],
            $S('section', ['Screenings']),
            ['Number of screenings', $sum['screenings']],
            ['Latest screening', $latest ? $latest->date->format('Y-m-d') : ''],
            ['Latest score', $latest ? $latest->score : ''],
            ['Latest risk', $latest ? $labels[$latest->risk] : ''],
            ['First score', $sum['first'] ? $sum['first']->score : ''],
            ['Change since first screening', $sum['change'] ?? ''],
            ['Average score', $sum['average'] ?? ''],
            ['Lowest / highest score', $sum['screenings'] ? $sum['lowest'] . ' / ' . $sum['highest'] : ''],
        ], ['title' => 'Screening records – ' . $child->Cname, 'subtitle' => $sub, 'decimal' => []]);

        $rows = $h['records']->map(fn ($r) => [$r->date->format('Y-m-d'), $r->age, $r->score, $r->questions, $labels[$r->risk], $r->atRisk])->all();
        $rows[] = $S('total', ['TOTAL', $sum['screenings'] . ' screenings', $sum['average'] ?? '', '', '', '']);
        $xlsx->addSheet('Screening records', ['Date', 'Age (months)', 'Score', 'Questions', 'Risk level', 'At-risk answers'], $rows,
            ['title' => 'All screening records (newest first)', 'subtitle' => $sub, 'decimal' => []]);

        $rows = [];
        foreach (['LOW', 'MEDIUM', 'HIGH'] as $level) {
            $rows[] = [$labels[$level], $h['scoreBands'][$level]['range'], $h['riskDistribution'][$level]['count'], $h['riskDistribution'][$level]['share']];
        }
        $rows[] = $S('total', ['TOTAL', '0–20', $sum['screenings'], $sum['screenings'] ? 1.0 : 0.0]);
        $xlsx->addSheet('Risk distribution', ['Risk level', 'Score range', 'Screenings', 'Share'], $rows,
            ['title' => 'Risk level distribution', 'subtitle' => $sub, 'percent' => [3]]);

        $rows = $h['questions']->map(fn ($q) => [$q->number, $q->question, $q->atRiskTimes, $q->answered, $q->share, (string) $q->latestAnswer . ($q->latestAtRisk ? ' (at risk)' : '')])->all();
        $xlsx->addSheet('Answer distribution', ['#', 'Question', 'At-risk answers', 'Times answered', 'Share at risk', 'Latest answer'], $rows,
            ['title' => 'How often each question scored a point', 'subtitle' => $sub, 'percent' => [4], 'filter' => true]);

        $dates = $h['chron']->map(fn ($r) => $r->date->format('Y-m-d'))->all();
        $rows = $h['questions']->map(fn ($q) => array_merge([$q->number, $q->question], array_map(fn ($a) => str_starts_with($a, '!') ? substr($a, 1) . ' *' : $a, $q->history)))->all();
        $rows[] = $S('total', array_merge(['', 'Score'], $h['chron']->map(fn ($r) => $r->score)->all()));
        $xlsx->addSheet('Answers by screening', array_merge(['#', 'Question'], $dates), $rows,
            ['title' => 'Answers in each screening (oldest to newest)', 'subtitle' => array_merge($sub, ['* = at-risk answer (scored a point)'])]);

        return $xlsx;
    }

    private function ownTest(Request $request, int $testID): ScreeningTest
    {
        $test = ScreeningTest::with(['child.parent', 'child.currentAssignment.therapist', 'result'])->find($testID);
        abort_if($test === null || (int) $test->parentID !== $this->parentID($request), 404, 'Report not found');

        return $test;
    }

    private function parentID(Request $request): int
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');

        return (int) $user->userID;
    }
}
