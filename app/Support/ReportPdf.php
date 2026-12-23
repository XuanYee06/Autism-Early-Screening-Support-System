<?php

namespace App\Support;

use App\Models\Child;
use App\Models\ScreeningTest;
use Illuminate\Support\Collection;

/**
 * Builds the downloadable PDF reports with SimplePdf:
 *  - screeningReport(): one M-CHAT-R test, for the parent (and the NGO);
 *  - childRecord(): a child's full screening history, for the NGO;
 *  - summaryReport() / exceptionReport() / detailedReport(): the NGO reports (Topic V output design).
 */
class ReportPdf
{
    private const BLUE = [0.118, 0.306, 0.612];
    private const RISK_FILL = ['LOW' => [0.89, 0.96, 0.92], 'MEDIUM' => [1, 0.95, 0.86], 'HIGH' => [0.99, 0.89, 0.88]];
    private const RISK_TEXT = ['LOW' => [0.11, 0.42, 0.25], 'MEDIUM' => [0.54, 0.33, 0], 'HIGH' => [0.61, 0.13, 0.09]];
    private const RISK_LABEL = ['LOW' => 'Low risk', 'MEDIUM' => 'Medium risk', 'HIGH' => 'High risk'];

    public static function screeningReport(ScreeningTest $test, ?string $therapistLine = null): string
    {
        $result = $test->result;
        $child = $test->child;
        $pdf = new SimplePdf('M-CHAT-R Screening Report', 'AESSS - Autism Early Screening Support System   |   Generated ' . now()->format('d M Y, h:i A'));

        self::banner($pdf, 'M-CHAT-R Screening Report', 'Autism Early Screening Support System (AESSS)');

        // Result box
        $risk = $result?->riskLevel ?? $test->riskLevel;
        $y = $pdf->getY();
        $pdf->rect(SimplePdf::MARGIN, $y, SimplePdf::W - 2 * SimplePdf::MARGIN, 64, self::RISK_FILL[$risk]);
        $pdf->text(SimplePdf::MARGIN + 16, $y + 12, 'Total score', 9, false, [0.35, 0.38, 0.43]);
        $pdf->text(SimplePdf::MARGIN + 16, $y + 26, $test->totalScore . ' / ' . ($test->getQuestionCount() ?: 20), 22, true, self::RISK_TEXT[$risk]);
        $pdf->text(SimplePdf::MARGIN + 190, $y + 12, 'Risk level', 9, false, [0.35, 0.38, 0.43]);
        $pdf->text(SimplePdf::MARGIN + 190, $y + 26, self::RISK_LABEL[$risk], 22, true, self::RISK_TEXT[$risk]);
        $pdf->text(SimplePdf::MARGIN + 380, $y + 12, 'Date of screening', 9, false, [0.35, 0.38, 0.43]);
        $pdf->text(SimplePdf::MARGIN + 380, $y + 30, $test->dateTaken->format('d M Y'), 13, true);
        $pdf->setY($y + 78);

        $pdf->heading('Child');
        $pdf->keyValues([
            'Name' => $child?->Cname ?? '-',
            'MyKid number' => $child?->childIC ?? '-',
            'Date of birth' => $child?->DOB?->format('d M Y') ?? '-',
            'Age at screening' => $test->childAgeInMonths . ' months',
            'Gender' => $test->childGender,
            'Parent / guardian' => $child?->parent?->Pname ?? '-',
        ]);

        $pdf->heading('Recommended next steps');
        $pdf->paragraph((string) ($result?->communicationSummary ?? ''), 10);
        if ($therapistLine) {
            $pdf->moveDown(4);
            $pdf->paragraph($therapistLine, 10, true, self::BLUE);
        }

        $pdf->heading('Answers');
        $rows = [];
        $colors = [];
        foreach ($test->answerRows() as $i => $row) {
            $rows[] = [$row['number'], $row['question'], $row['answer'] ?? '-', $row['isAtRisk'] ? 'At-risk answer' : ''];
            if ($row['isAtRisk']) {
                $colors[$i] = [1, 0.95, 0.94];
            }
        }
        $pdf->table(['#', 'Question', 'Answer', ''], $rows, [0.06, 0.66, 0.1, 0.18], $colors);

        $pdf->paragraph('Scoring: each at-risk answer scores 1 point. 0-2 low risk, 3-7 medium risk, 8 or more high risk (M-CHAT-R, Robins, Fein & Barton, 2009).', 8.5, false, [0.4, 0.44, 0.5]);
        $pdf->paragraph('This is a screening result and not a medical diagnosis. Please discuss it with a healthcare professional.', 8.5, true, [0.4, 0.44, 0.5]);

        return $pdf->output();
    }

    public static function childRecord(Child $child, ?string $therapistLine = null, string $portal = 'AESSS NGO Admin Portal'): string
    {
        $pdf = new SimplePdf('Child Screening Record', $portal . '   |   Confidential   |   Generated ' . now()->format('d M Y, h:i A'));
        self::banner($pdf, 'Child Screening Record', $child->Cname);

        $pdf->heading('Child and parent');
        $pdf->keyValues([
            'Child' => $child->Cname,
            'MyKid number' => $child->childIC,
            'Date of birth / age' => $child->DOB->format('d M Y') . ' (' . $child->getAgeInMonths() . ' months)',
            'Gender' => $child->gender,
            'Screening eligibility' => $child->screeningEligibilityText(),
            'Parent' => ($child->parent?->Pname ?? '-') . ' (' . ($child->parent?->parentCode ?? '-') . ') - ' . ($child->parent?->email ?? '') . ' - ' . ($child->parent?->phoneNo ?? ''),
            'Address' => (string) $child->address,
            'Therapist' => $therapistLine ?? 'Not assigned',
        ]);

        $pdf->heading('Screening history');
        $tests = $child->screeningTests;
        if ($tests->isEmpty()) {
            $pdf->paragraph('No screening has been done yet.');
        } else {
            $rows = [];
            $colors = [];
            foreach ($tests as $i => $t) {
                $risk = $t->result?->riskLevel ?? $t->riskLevel;
                $rows[] = [$t->dateTaken->format('d M Y'), $t->childAgeInMonths . ' months', $t->totalScore . ' / ' . ($t->getQuestionCount() ?: 20), self::RISK_LABEL[$risk], (int) ($t->result?->followUpCount ?? 0)];
                $colors[$i] = self::RISK_FILL[$risk];
            }
            $pdf->table(['Date', 'Age', 'Score', 'Risk', 'Reminders'], $rows, [0.24, 0.18, 0.18, 0.24, 0.16], $colors);

            $latest = $tests->first();
            $pdf->heading('Latest screening – answers at risk');
            $atRisk = array_filter($latest->answerRows(), fn ($r) => $r['isAtRisk']);
            if ($atRisk === []) {
                $pdf->paragraph('No at-risk answers in the latest screening.');
            } else {
                $pdf->table(['#', 'Question', 'Answer'], array_map(fn ($r) => [$r['number'], $r['question'], $r['answer']], array_values($atRisk)), [0.07, 0.78, 0.15]);
            }
        }

        $pdf->paragraph('M-CHAT-R results are early screening information only and are not a medical diagnosis.', 8.5, true, [0.4, 0.44, 0.5]);

        return $pdf->output();
    }

    /**
     * Therapist Portal: caseload report – every child assigned to the therapist,
     * with the latest result, score change since the first screening and eligibility.
     * $rows come from NgoChildDA::search(['therapist' => id]).
     */
    public static function therapistCaseload(\App\Models\Therapist $therapist, Collection $rows): string
    {
        $pdf = new SimplePdf('Therapist Caseload Report', 'AESSS NGO Admin Portal   |   Confidential   |   Generated ' . now()->format('d M Y, h:i A'));
        self::banner($pdf, 'Caseload Report', $therapist->fullName . ' - ' . $therapist->specialisation);

        $high = $rows->where('latestRisk', 'HIGH')->count();
        $medium = $rows->where('latestRisk', 'MEDIUM')->count();
        $eligible = $rows->where('eligible', true)->count();
        self::statTiles($pdf, [
            ['Children tracked', (string) $rows->count()],
            ['High risk', (string) $high],
            ['Medium risk', (string) $medium],
            ['Can be screened now', (string) $eligible],
        ]);

        $pdf->heading('Therapist');
        $pdf->keyValues([
            'Name' => $therapist->fullName,
            'Specialisation' => $therapist->specialisation,
            'Centre' => $therapist->centre ?: '-',
            'Contact' => trim(($therapist->phoneNo ?: '') . '   ' . ($therapist->email ?: '')) ?: '-',
            'Caseload' => $rows->count() . ' of ' . (int) $therapist->maxCaseload . ' children',
        ]);

        $pdf->heading('Children');
        if ($rows->isEmpty()) {
            $pdf->paragraph('No children are assigned to this therapist.');
        } else {
            $table = [];
            $colors = [];
            foreach ($rows->values() as $i => $r) {
                $first = $r->child->screeningResults->last()?->test?->totalScore;
                $change = ($first !== null && $r->latestScore !== null && $r->screeningCount > 1)
                    ? sprintf('%+d', $r->latestScore - $first) : '-';
                $table[] = [
                    $r->child->Cname,
                    $r->ageInMonths . ' mo',
                    $r->latestRisk ? self::RISK_LABEL[$r->latestRisk] : 'Not screened',
                    $r->latestScore !== null ? (string) $r->latestScore : '-',
                    $change,
                    $r->latestDate ? $r->latestDate->format('d M Y') : '-',
                    (string) $r->screeningCount,
                    $r->eligible ? 'Yes' : 'No',
                ];
                if ($r->latestRisk) {
                    $colors[$i] = self::RISK_FILL[$r->latestRisk];
                }
            }
            $pdf->table(['Child', 'Age', 'Latest risk', 'Score', 'Change', 'Last screened', 'Tests', 'Can screen'], $table,
                [0.24, 0.08, 0.14, 0.08, 0.09, 0.15, 0.08, 0.14], $colors);
            $pdf->paragraph('Change = latest score minus the score of the first screening (a negative number means fewer at-risk answers).', 8.5, false, [0.4, 0.44, 0.5]);
        }

        $pdf->paragraph('M-CHAT-R results are early screening information only and are not a medical diagnosis.', 8.5, true, [0.4, 0.44, 0.5]);

        return $pdf->output();
    }

    /** $period: summary, weekly, monthly or detailed (all reports start with the summary). */
    /**
     * Parent: all screening records of one child with their distribution details
     * (risk levels, score bands, answers per question and the answers of each screening).
     * $h comes from ChildHistory::build().
     */
    public static function childHistory(array $h): string
    {
        $child = $h['child'];
        $sum = $h['summary'];
        $pdf = new SimplePdf('Screening Records', 'AESSS - Autism Early Screening Support System   |   Generated ' . now()->format('d M Y, h:i A'));
        self::banner($pdf, 'Screening Records', $child->Cname . ' - all M-CHAT-R screenings and distribution details');

        $therapist = $child->currentAssignment?->therapist;
        $pdf->heading('Child');
        $pdf->keyValues([
            'Child' => $child->Cname,
            'MyKid number' => $child->childIC,
            'Date of birth / age' => $child->DOB->format('d M Y') . '   (' . $child->getAgeInMonths() . ' months now)',
            'Parent' => ($child->parent?->Pname ?? '-') . '   (Parent ID ' . ($child->parent?->parentCode ?? '-') . ')',
            'Therapist' => $therapist ? $therapist->fullName . ' - ' . $therapist->specialisation . ($therapist->phoneNo ? ', ' . $therapist->phoneNo : '') : 'Not assigned',
        ]);

        if ($sum['screenings'] === 0) {
            $pdf->paragraph('No screening has been done for this child yet. ' . $child->screeningEligibilityText());

            return $pdf->output();
        }

        $latest = $sum['latest'];
        self::statTiles($pdf, [
            ['Screenings', $sum['screenings']],
            ['Latest score (' . $latest->date->format('d M Y') . ')', $latest->score . ' / ' . $latest->questions],
            ['Latest risk', self::RISK_LABEL[$latest->risk]],
            ['Change since first', $sum['change'] === null ? '-' : sprintf('%+d', $sum['change'])],
        ]);

        // 1. Every screening record (newest first) and a summary line.
        $pdf->heading('1. All screening records');
        $rows = [];
        $colors = [];
        foreach ($h['records']->values() as $i => $r) {
            $rows[] = [$r->date->format('d M Y'), $r->age . ' months', $r->score . ' / ' . $r->questions, self::RISK_LABEL[$r->risk], (string) $r->atRisk];
            $colors[$i] = self::RISK_FILL[$r->risk];
        }
        $last = count($rows);
        $rows[] = ['TOTAL: ' . $sum['screenings'] . ' screenings', '', 'avg ' . $sum['average'] . ' (range ' . $sum['lowest'] . '-' . $sum['highest'] . ')', '', ''];
        $pdf->table(['Date', 'Age at screening', 'Score', 'Risk level', 'At-risk answers'], $rows, [0.2, 0.18, 0.26, 0.18, 0.18],
            $colors + [$last => [0.93, 0.95, 0.98]], [$last => true]);

        // 2. Distribution of the risk levels and score bands.
        $pdf->heading('2. Risk level distribution');
        $rows = [];
        foreach (['LOW', 'MEDIUM', 'HIGH'] as $level) {
            $b = $h['scoreBands'][$level];
            $rows[] = [self::RISK_LABEL[$level], str_replace('–', '-', $b['range']), (string) $h['riskDistribution'][$level]['count'], round(100 * $h['riskDistribution'][$level]['share']) . '%'];
        }
        $rows[] = ['TOTAL', '0-20', (string) $sum['screenings'], '100%'];
        $pdf->table(['Risk level', 'Score range', 'Screenings', 'Share'], $rows, [0.3, 0.25, 0.2, 0.25],
            [0 => self::RISK_FILL['LOW'], 1 => self::RISK_FILL['MEDIUM'], 2 => self::RISK_FILL['HIGH'], 3 => [0.93, 0.95, 0.98]], [3 => true]);

        // 3. How often each question was answered "at risk".
        $pdf->heading('3. Answer distribution by question');
        $pdf->paragraph('How many of the ' . $sum['screenings'] . ' screenings scored a point on each question. Questions that score a point often are the behaviours worth discussing with a doctor.', 8.5, false, [0.4, 0.44, 0.5]);
        $rows = [];
        $colors = [];
        foreach ($h['questions']->values() as $i => $q) {
            $rows[] = [(string) $q->number, $q->question, $q->atRiskTimes . ' of ' . $q->answered, round(100 * $q->share) . '%', ($q->latestAnswer ?? '-') . ($q->latestAtRisk ? ' (at risk)' : '')];
            if ($q->share >= 0.5) {
                $colors[$i] = self::RISK_FILL['HIGH'];
            } elseif ($q->share > 0) {
                $colors[$i] = self::RISK_FILL['MEDIUM'];
            }
        }
        $pdf->table(['#', 'Question', 'At-risk answers', 'Share', 'Latest answer'], $rows, [0.05, 0.53, 0.14, 0.09, 0.19], $colors);

        // 4. Answers of each screening side by side (latest 6 screenings).
        $chron = $h['chron']->slice(-6)->values();
        $pdf->heading('4. Answers in each screening' . ($h['chron']->count() > 6 ? ' (latest 6)' : ''));
        $pdf->paragraph('Answers marked * scored a point (at-risk answer).', 8.5, false, [0.4, 0.44, 0.5]);
        $offset = $h['chron']->count() - $chron->count();
        $rows = [];
        foreach ($h['questions'] as $q) {
            $cells = [(string) $q->number, mb_strimwidth($q->question, 0, 70, '...')];
            foreach (array_slice($q->history, $offset) as $a) {
                $cells[] = str_starts_with($a, '!') ? substr($a, 1) . ' *' : $a;
            }
            $rows[] = $cells;
        }
        $n = max(1, $chron->count());
        $dateW = min(0.12, 0.55 / $n);
        $widths = array_merge([0.05, 0.95 - 0.05 - $dateW * $n], array_fill(0, $n, $dateW));
        $pdf->table(array_merge(['#', 'Question'], $chron->map(fn ($r) => $r->date->format('d/m/y'))->all()), $rows, $widths);

        $pdf->paragraph('M-CHAT-R results are early screening information only and are not a medical diagnosis.', 8.5, true, [0.4, 0.44, 0.5]);

        return $pdf->output();
    }

    // =====================================================================
    // NGO reports, following output design (Topic V): Summary, Exception, Detailed.
    // Each has a report header (title, date, prepared by), column headings repeated on
    // every page, control breaks with group footers, a grand total and page numbers.
    // =====================================================================

    /** Summary report: one line per group with a TOTAL line. $variant: summary, weekly or monthly. */
    public static function summaryReport(string $variant, array $summary, array $exCounts, array $tables, string $staffName): string
    {
        $title = 'NGO Summary Report' . ['summary' => '', 'weekly' => ' - Weekly', 'monthly' => ' - Monthly'][$variant];
        $pdf = new SimplePdf($title, 'AESSS NGO Admin Portal   |   Confidential   |   Prepared by ' . $staffName . ' on ' . now()->format('d M Y, h:i A'));
        self::banner($pdf, $title, 'Autism Early Screening Support System (AESSS) - as of ' . now()->format('d M Y, h:i A'));

        self::needActionBox($pdf, $exCounts);           // 1. highest priority, largest
        self::riskTiles($pdf, $summary);                // 2. latest risk of screened children

        $pdf->heading('Supporting figures');            // 3. smaller figures
        $pdf->keyValues([
            'Children registered / screened' => $summary['registeredChildren'] . ' / ' . $summary['childrenScreened'],
            'Screenings done (all)' => $summary['totalScreenings'] . '   (this week ' . $summary['thisWeek'] . ', this month ' . $summary['thisMonth'] . ')',
            'Average score' => (string) ($summary['averageScore'] ?? '-'),
            'At-risk children with a therapist' => $summary['atRiskWithTherapist'] . ' of ' . $summary['atRiskChildren'],
            'Active therapists' => $summary['activeTherapists'],
            'Reminders / NGO follow-ups sent' => $summary['remindersSent'] . ' / ' . $summary['followUpsSent'],
        ], 200);

        foreach ($tables as $i => $g) {
            $pdf->heading(($i + 1) . '. Summary by ' . strtolower($g['label']));
            $pdf->paragraph($g['basis'], 8.5, false, [0.4, 0.44, 0.5]);
            self::groupTable($pdf, $g);
        }

        $pdf->paragraph('M-CHAT-R results are early screening information only and are not a medical diagnosis.', 8.5, true, [0.4, 0.44, 0.5]);

        return $pdf->output();
    }

    /** Exception report: only children who need action, grouped by reason (control break) with subtotals. */
    public static function exceptionReport(array $groups, array $exCounts, string $staffName): string
    {
        $pdf = new SimplePdf('NGO Exception Report', 'AESSS NGO Admin Portal   |   Confidential   |   Prepared by ' . $staffName . ' on ' . now()->format('d M Y, h:i A'));
        self::banner($pdf, 'NGO Exception Report', 'Children who need action - as of ' . now()->format('d M Y, h:i A'));
        self::needActionBox($pdf, $exCounts);

        $rows = [];
        $colors = [];
        $bold = [];
        foreach ($groups as $g) {
            $colors[count($rows)] = [0.90, 0.93, 0.98];
            $bold[count($rows)] = true;
            $rows[] = ['__span' => strtoupper(str_replace('–', '-', $g['label'])) . '   -   Action: ' . $g['action']];
            foreach ($g['rows'] as $r) {
                $rows[] = [
                    $r->child->Cname,
                    $r->ageInMonths . ' mo',
                    trim(($r->parent?->Pname ?? '-') . "\n" . ($r->parent?->parentCode ?? '') . '  ' . ($r->parent?->phoneNo ?? '')),
                    $r->latestRisk ? self::RISK_LABEL[$r->latestRisk] . ' (' . $r->latestScore . ')' : 'Not screened',
                    $r->detail,
                    $r->therapist?->fullName ?? '-',
                ];
                if ($r->latestRisk) {
                    $colors[count($rows) - 1] = self::RISK_FILL[$r->latestRisk];
                }
            }
            $bold[count($rows)] = true;
            $rows[] = ['__span' => 'Subtotal: ' . count($g['rows']) . ' ' . (count($g['rows']) === 1 ? 'child' : 'children')];
        }
        $bold[count($rows)] = true;
        $colors[count($rows)] = [0.93, 0.95, 0.98];
        $rows[] = ['__span' => 'GRAND TOTAL: ' . $exCounts['total'] . ' children need action'];

        $pdf->table(['Child', 'Age', 'Parent (ID, phone)', 'Latest result', 'Details', 'Therapist'], $rows,
            [0.22, 0.07, 0.22, 0.15, 0.19, 0.15], $colors, $bold);
        $pdf->paragraph('Each child appears once, in the most urgent group that applies.', 8.5, false, [0.4, 0.44, 0.5]);

        return $pdf->output();
    }

    /** Detailed report: one line for every screening record, grouped by month, subtotals and grand total. */
    public static function detailedReport(array $records, string $staffName): string
    {
        $pdf = new SimplePdf('NGO Detailed Report', 'AESSS NGO Admin Portal   |   Confidential   |   Prepared by ' . $staffName . ' on ' . now()->format('d M Y, h:i A'));
        $f = $records['filters'] ?? [];
        $range = trim((! empty($f['from']) ? 'from ' . $f['from'] . ' ' : '') . (! empty($f['to']) ? 'to ' . $f['to'] . ' ' : '') . (! empty($f['risk']) ? '(' . strtolower(self::RISK_LABEL[$f['risk']] ?? '') . ' only)' : ''));
        self::banner($pdf, 'NGO Detailed Report', 'Every screening record' . ($range ? ' ' . $range : '') . ' - as of ' . now()->format('d M Y, h:i A'));

        $t = $records['totals'];
        self::statTiles($pdf, [
            ['Screening records', $t['screenings']],
            ['Children', $t['children']],
            ['Average score', $t['average'] ?? '-'],
            ['High / Medium / Low', $t['HIGH'] . ' / ' . $t['MEDIUM'] . ' / ' . $t['LOW']],
        ]);

        $rows = [];
        $colors = [];
        $bold = [];
        $foot = fn ($label, $x) => ['__span' => $label . ':   ' . $x['screenings'] . ' screenings, ' . $x['children'] . ' children   |   average score ' . ($x['average'] ?? '-') . '   |   High ' . $x['HIGH'] . '   Medium ' . $x['MEDIUM'] . '   Low ' . $x['LOW']];
        foreach ($records['groups'] as $g) {
            $colors[count($rows)] = [0.90, 0.93, 0.98];
            $bold[count($rows)] = true;
            $rows[] = ['__span' => strtoupper($g['label'])];
            foreach ($g['rows'] as $test) {
                $risk = $test->result?->riskLevel ?? $test->riskLevel;
                $rows[] = [
                    $test->dateTaken->format('d M Y'),
                    (string) $test->child?->Cname,
                    (string) $test->child?->parent?->parentCode,
                    (string) $test->childAgeInMonths,
                    (string) $test->childGender,
                    (string) $test->totalScore,
                    self::RISK_LABEL[$risk],
                    $test->child?->currentAssignment?->therapist?->fullName ?? '-',
                ];
            }
            $bold[count($rows)] = true;
            $rows[] = $foot($g['label'] . ' subtotal', $g['footer']);
        }
        $bold[count($rows)] = true;
        $colors[count($rows)] = [0.93, 0.95, 0.98];
        $rows[] = $foot('GRAND TOTAL', $t);

        if ($records['groups'] === []) {
            $pdf->paragraph('No screening records for this selection.');
        } else {
            $pdf->table(['Date', 'Child', 'Parent ID', 'Age (mo)', 'Gender', 'Score', 'Risk', 'Therapist'], $rows,
                [0.12, 0.21, 0.12, 0.08, 0.08, 0.07, 0.12, 0.2], $colors, $bold);
        }
        $pdf->paragraph('M-CHAT-R results are early screening information only and are not a medical diagnosis.', 8.5, true, [0.4, 0.44, 0.5]);

        return $pdf->output();
    }

    /** The largest element: how many children need action now, with the reasons. */
    private static function needActionBox(SimplePdf $pdf, array $exCounts): void
    {
        $pdf->ensureSpace(96);
        $y = $pdf->getY();
        $w = SimplePdf::W - 2 * SimplePdf::MARGIN;
        $urgent = $exCounts['total'] > 0;
        $pdf->rect(SimplePdf::MARGIN, $y, $w, 84, $urgent ? [0.72, 0.2, 0.16] : [0.12, 0.48, 0.29]);
        $pdf->text(SimplePdf::MARGIN + 18, $y + 14, (string) $exCounts['total'], 40, true, [1, 1, 1]);
        $pdf->text(SimplePdf::MARGIN + 100, $y + 14, $urgent ? 'children need action now' : 'No child needs action right now', 16, true, [1, 1, 1]);
        $lines = [];
        foreach (\App\DataAccess\ReportDA::EXCEPTIONS as $code => [$label]) {
            $lines[] = $exCounts[$code] . '  ' . str_replace('–', '-', $label);
        }
        $pdf->text(SimplePdf::MARGIN + 100, $y + 40, $lines[0] . '      ' . $lines[1], 9, false, [1, 0.92, 0.9]);
        $pdf->text(SimplePdf::MARGIN + 100, $y + 56, $lines[2] . '      ' . $lines[3], 9, false, [1, 0.92, 0.9]);
        $pdf->setY($y + 96);
    }

    /** Second priority: latest risk of screened children (red, amber, green). */
    private static function riskTiles(SimplePdf $pdf, array $summary): void
    {
        $pdf->ensureSpace(70);
        $y = $pdf->getY();
        $w = (SimplePdf::W - 2 * SimplePdf::MARGIN - 2 * 10) / 3;
        $screened = max(1, $summary['childrenScreened']);
        foreach (['HIGH', 'MEDIUM', 'LOW'] as $i => $level) {
            $x = SimplePdf::MARGIN + $i * ($w + 10);
            $n = $summary['latestByRisk'][$level];
            $pdf->rect($x, $y, $w, 58, self::RISK_FILL[$level]);
            $pdf->text($x + 12, $y + 8, (string) $n, 24, true, self::RISK_TEXT[$level]);
            $pdf->text($x + 12, $y + 38, 'Children at ' . strtolower(self::RISK_LABEL[$level]) . '  (' . round(100 * $n / $screened) . '%)', 9, true, self::RISK_TEXT[$level]);
        }
        $pdf->setY($y + 70);
    }

    /** One line per group and a bold TOTAL line (ReportDA::summaryGroups). */
    private static function groupTable(SimplePdf $pdf, array $g): void
    {
        $line = fn ($r) => [str_replace('–', '-', $r['group']), $r['screenings'], $r['children'], $r['HIGH'], $r['MEDIUM'], $r['LOW'], $r['atRiskPct'] . '%', (string) ($r['average'] ?? '-')];
        $rows = array_map($line, $g['rows']);
        $rows[] = $line($g['totals']);
        $last = count($rows) - 1;
        $pdf->table([$g['label'], 'Screenings', 'Children', 'High', 'Medium', 'Low', 'At risk', 'Avg score'], $rows,
            [0.28, 0.11, 0.1, 0.09, 0.1, 0.09, 0.11, 0.12], [$last => [0.93, 0.95, 0.98]], [$last => true]);
    }

    private static function banner(SimplePdf $pdf, string $title, string $subtitle): void
    {
        $pdf->rect(0, 0, SimplePdf::W, 74, self::BLUE);
        $pdf->rect(SimplePdf::MARGIN, 18, 36, 36, [1, 1, 1]);
        $pdf->text(SimplePdf::MARGIN + 11, 26, 'A', 20, true, self::BLUE);
        $pdf->text(SimplePdf::MARGIN + 50, 20, $title, 18, true, [1, 1, 1]);
        $pdf->text(SimplePdf::MARGIN + 50, 44, $subtitle, 10, false, [0.85, 0.9, 1]);
        $pdf->setY(92);
    }

    private static function statTiles(SimplePdf $pdf, array $tiles): void
    {
        $pdf->ensureSpace(60);
        $y = $pdf->getY();
        $w = (SimplePdf::W - 2 * SimplePdf::MARGIN - 3 * 8) / 4;
        foreach ($tiles as $i => [$label, $value]) {
            $x = SimplePdf::MARGIN + $i * ($w + 8);
            $pdf->rect($x, $y, $w, 50, [0.95, 0.96, 0.98]);
            $pdf->text($x + 10, $y + 8, (string) $value, 18, true, self::BLUE);
            $pdf->text($x + 10, $y + 32, $label, 8.5, false, [0.35, 0.38, 0.43]);
        }
        $pdf->setY($y + 60);
    }

    /** Stacked bars (low / medium / high) for each period. */
    private static function barChart(SimplePdf $pdf, array $series): void
    {
        $height = 120;
        $pdf->ensureSpace($height + 40);
        $top = $pdf->getY();
        $left = SimplePdf::MARGIN + 24;
        $width = SimplePdf::W - SimplePdf::MARGIN - $left;
        $max = max(1, max(array_column($series, 'total')));
        $slot = $width / max(1, count($series));
        $barW = min(28, $slot * 0.6);

        $pdf->line($left, $top + $height, $left + $width, $top + $height, [0.7, 0.73, 0.78]);
        $pdf->text(SimplePdf::MARGIN, $top - 2, (string) $max, 7.5, false, [0.5, 0.55, 0.6]);
        $pdf->text(SimplePdf::MARGIN, $top + $height - 8, '0', 7.5, false, [0.5, 0.55, 0.6]);

        foreach ($series as $i => $b) {
            $x = $left + $i * $slot + ($slot - $barW) / 2;
            $y = $top + $height;
            foreach (['LOW' => [0.12, 0.48, 0.29], 'MEDIUM' => [0.66, 0.38, 0], 'HIGH' => [0.72, 0.2, 0.16]] as $level => $rgb) {
                $h = $b[$level] / $max * $height;
                if ($h > 0) {
                    $y -= $h;
                    $pdf->rect($x, $y, $barW, $h, $rgb);
                }
            }
            if ($b['total'] > 0) {
                $pdf->text($x + $barW / 2 - 3, $y - 11, (string) $b['total'], 7.5, true);
            }
            $pdf->text($x - 4, $top + $height + 5, $b['label'], 7, false, [0.4, 0.44, 0.5]);
        }
        $legendY = $top + $height + 20;
        foreach ([['Low', [0.12, 0.48, 0.29]], ['Medium', [0.66, 0.38, 0]], ['High', [0.72, 0.2, 0.16]]] as $k => [$label, $rgb]) {
            $pdf->rect($left + $k * 70, $legendY + 1, 8, 8, $rgb);
            $pdf->text($left + $k * 70 + 12, $legendY, $label, 8, false, [0.35, 0.38, 0.43]);
        }
        $pdf->setY($legendY + 22);
    }
}
