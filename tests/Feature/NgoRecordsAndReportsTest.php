<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\ScreeningTest;
use App\Models\Therapist;
use App\Models\TherapistAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Added features: parent screening reports, NGO children records (search / sort /
 * filter), Excel export, PDF reports, statistics tabs, therapists and follow-ups.
 * Run with: vendor/bin/phpunit --filter=NgoRecordsAndReportsTest
 */
class NgoRecordsAndReportsTest extends TestCase
{
    use RefreshDatabase;

    private function screen(User $parent, $child, int $score): ScreeningTest
    {
        $this->actingAsAccount($parent)->post("/screening/{$child->childID}", ['answers' => $this->answersWithScore($score)]);

        return ScreeningTest::latest('testID')->first();
    }

    private function staff(): User
    {
        return $this->createAccount(User::ROLE_NGO_STAFF);
    }

    private function therapist(array $override = []): Therapist
    {
        return Therapist::create($override + [
            'fullName' => 'Dr. Lim Mei Ling', 'specialisation' => 'Speech and language therapy',
            'email' => uniqid('t') . '@clinic.my', 'phoneNo' => '07-5531234', 'maxCaseload' => 5,
            'isActive' => true, 'createdAt' => now(),
        ]);
    }

    // ---------------------------------------------------------------- parent reports

    public function test_parent_can_view_and_download_their_report(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20, 'Aina');
        $test = $this->screen($parent, $child, 9);

        $this->actingAsAccount($parent)->get(route('screening.result', $test->testID))
            ->assertOk()->assertSee(route('reports.show', $test->testID))->assertSee(route('reports.download', $test->testID));

        $this->actingAsAccount($parent)->get('/reports')->assertOk()->assertSee('Aina')->assertSee('Download PDF');
        $this->actingAsAccount($parent)->get("/reports/{$test->testID}")
            ->assertOk()->assertSee('M-CHAT-R Screening Report')->assertSee('If you point at something far away')->assertSee('At-risk answer');

        $pdf = $this->actingAsAccount($parent)->get("/reports/{$test->testID}/download");
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdf->getContent());
        $this->assertStringContainsString('attachment; filename="MCHAT-R_Report_aina', $pdf->headers->get('Content-Disposition'));
    }

    public function test_parent_cannot_open_another_parents_report(): void
    {
        $owner = $this->createAccount();
        $test = $this->screen($owner, $this->createChildAged($owner, 20), 1);

        $other = $this->createAccount();
        $this->actingAsAccount($other)->get("/reports/{$test->testID}")->assertNotFound();
        $this->actingAsAccount($other)->get("/reports/{$test->testID}/download")->assertNotFound();
        $this->actingAsAccount($this->staff())->get('/reports')->assertForbidden();
    }

    // ---------------------------------------------------------------- NGO children list

    public function test_ngo_can_search_filter_and_sort_children(): void
    {
        $parent = $this->createAccount();
        $aina = $this->createChildAged($parent, 20, 'Aina');
        $badrul = $this->createChildAged($parent, 22, 'Badrul');
        $chong = $this->createChildAged($parent, 10, 'Chong');
        $this->screen($parent, $aina, 9);      // HIGH
        $this->screen($parent, $badrul, 4);    // MEDIUM
        $staff = $this->staff();

        $this->actingAsAccount($staff)->get('/ngo/children')
            ->assertOk()->assertSeeInOrder(['Aina', 'Badrul', 'Chong'])->assertSee('3 children found');

        $this->actingAsAccount($staff)->get('/ngo/children?sort=name_desc')->assertSeeInOrder(['Chong', 'Badrul', 'Aina']);
        $this->actingAsAccount($staff)->get('/ngo/children?sort=age_asc')->assertSeeInOrder(['Chong', 'Aina', 'Badrul']);
        $this->actingAsAccount($staff)->get('/ngo/children?sort=risk')->assertSeeInOrder(['Aina', 'Badrul', 'Chong']);

        $this->actingAsAccount($staff)->get('/ngo/children?q=badr')->assertSee('Badrul')->assertDontSee('>Aina<', false)->assertSee('1 child found');
        $this->actingAsAccount($staff)->get('/ngo/children?risk=HIGH')->assertSee('Aina')->assertDontSee('Badrul');
        $this->actingAsAccount($staff)->get('/ngo/children?risk=AT_RISK')->assertSee('Aina')->assertSee('Badrul')->assertDontSee('Chong');
        $this->actingAsAccount($staff)->get('/ngo/children?risk=NONE')->assertSee('Chong')->assertDontSee('Badrul');
        $this->actingAsAccount($staff)->get('/ngo/children?age=under')->assertSee('Chong')->assertDontSee('Aina');
        $this->actingAsAccount($staff)->get('/ngo/children?q=' . urlencode($parent->email))->assertSee('3 children found');
    }

    public function test_ngo_sees_each_childs_screening_records_and_scores(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20, 'Aina');
        $this->screen($parent, $child, 1);
        $this->screen($parent, $child, 9);

        $this->actingAsAccount($this->staff())->get("/ngo/children/{$child->childID}")
            ->assertOk()
            ->assertSee('Screening records')
            ->assertSee('High risk')->assertSee('Low risk')
            ->assertSee('<b>9</b> / 20', false)
            ->assertSee('<b>1</b> / 20', false)
            ->assertSee('Send follow-up to parent');

        $pdf = $this->actingAsAccount($this->staff())->get("/ngo/children/{$child->childID}/record.pdf");
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    // ---------------------------------------------------------------- export and reports

    public function test_excel_export_has_all_report_sheets_and_follows_filters(): void
    {
        $parent = $this->createAccount();
        $this->screen($parent, $this->createChildAged($parent, 20, 'Aina'), 9);
        $this->createChildAged($parent, 22, 'Badrul');
        $this->therapist();

        $response = $this->actingAsAccount($this->staff())->get('/ngo/export?risk=HIGH');
        $response->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $response->getContent());

        $file = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($file, $response->getContent());
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($file) === true);
        $workbook = $zip->getFromName('xl/workbook.xml');
        $sheets = ['Summary', 'Summary by week', 'Summary by month', 'Summary by gender', 'Summary by age', 'Summary by state',
            'Summary by therapist', 'Score distribution', 'Exception report', 'Detailed report', 'Screenings', 'Children', 'Therapists'];
        foreach ($sheets as $sheet) {
            $this->assertStringContainsString("name=\"{$sheet}\"", $workbook);
        }
        $children = $zip->getFromName('xl/worksheets/sheet12.xml');
        $this->assertStringContainsString('Aina', $children);
        $this->assertStringNotContainsString('Badrul', $children);          // filtered: high risk only
        $this->assertStringContainsString('Dr. Lim Mei Ling', $zip->getFromName('xl/worksheets/sheet13.xml'));
        $this->assertStringContainsString('Total children who need action', $zip->getFromName('xl/worksheets/sheet1.xml'));
        $this->assertStringContainsString('High risk – no therapist assigned', $zip->getFromName('xl/worksheets/sheet9.xml'));
        $this->assertStringContainsString('GRAND TOTAL', $zip->getFromName('xl/worksheets/sheet10.xml'));
        $zip->close();
        @unlink($file);
    }

    public function test_ngo_pdf_reports_for_every_period(): void
    {
        $parent = $this->createAccount();
        $this->screen($parent, $this->createChildAged($parent, 20, 'Aina'), 9);
        $staff = $this->staff();

        foreach (['summary', 'weekly', 'monthly', 'detailed'] as $period) {
            $r = $this->actingAsAccount($staff)->get("/ngo/report?period={$period}");
            $r->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $r->getContent());
            $this->assertStringContainsString(ucfirst($period) . '_Report', $r->headers->get('Content-Disposition'));
        }
    }

    public function test_statistics_follow_summary_exception_and_detailed_reports(): void
    {
        $parent = $this->createAccount();
        $this->screen($parent, $this->createChildAged($parent, 20, 'Aina'), 9);
        $staff = $this->staff();

        // Summary report: biggest = children who need action; one line per group with a TOTAL line.
        $this->actingAsAccount($staff)->get('/ngo/statistics')->assertOk()
            ->assertSeeInOrder(['children need action now', 'Children at high risk', 'Children registered', 'Summary by month', 'TOTAL'])
            ->assertSee('Risk distribution')->assertSee('Exception report')->assertSee('Detailed report');
        $this->actingAsAccount($staff)->get('/ngo/statistics?tab=weekly')->assertOk()->assertSee('Summary by week');
        $this->actingAsAccount($staff)->get('/ngo/statistics?group=gender')->assertOk()->assertSee('Summary by gender')->assertSee('TOTAL');
        // Exception report: only children who need action, grouped by reason, subtotals.
        $this->actingAsAccount($staff)->get('/ngo/statistics?tab=exception')->assertOk()
            ->assertSee('High risk – no therapist assigned')->assertSee('Aina')->assertSee('Subtotal: 1 children')->assertSee('Grand total: 1 children need action');
        // Detailed report: every screening, grouped by month, subtotal and grand total.
        $this->actingAsAccount($staff)->get('/ngo/statistics?tab=detailed')->assertOk()
            ->assertSee(now()->format('F Y'))->assertSee('subtotal')->assertSee('GRAND TOTAL');
        $this->actingAsAccount($staff)->get('/ngo/statistics?tab=detailed&risk=LOW')->assertOk()->assertSee('No screening records for this selection.');
        foreach (['exception'] as $period) {
            $this->actingAsAccount($staff)->get("/ngo/report?period={$period}")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }
        $this->actingAsAccount($staff)->get('/ngo/dashboard')->assertOk()->assertSee('View statistics')->assertSee('Children at high risk');
    }

    // ---------------------------------------------------------------- therapists

    public function test_ngo_adds_edits_and_deactivates_therapists(): void
    {
        $staff = $this->staff();

        $this->actingAsAccount($staff)->post('/ngo/therapists', ['fullName' => '', 'specialisation' => 'Magic', 'maxCaseload' => 0, 'phoneNo' => '123'])
            ->assertSessionHasErrors(['fullName', 'specialisation', 'maxCaseload', 'phoneNo']);

        $this->actingAsAccount($staff)->post('/ngo/therapists', [
            'fullName' => 'Puan Siti Hajar', 'specialisation' => 'Occupational therapy', 'email' => 'siti@clinic.my',
            'phoneNo' => '012-7654321', 'centre' => 'Pusat Terapi Skudai', 'maxCaseload' => 8,
        ])->assertSessionHasNoErrors();

        $t = Therapist::where('fullName', 'Puan Siti Hajar')->first();
        $this->assertNotNull($t);
        $this->actingAsAccount($staff)->get('/ngo/therapists')->assertOk()->assertSee('Puan Siti Hajar')->assertSee('0 / 8');

        $this->actingAsAccount($staff)->put("/ngo/therapists/{$t->therapistID}", [
            'fullName' => 'Puan Siti Hajar', 'specialisation' => 'Occupational therapy', 'email' => 'siti@clinic.my', 'maxCaseload' => 12,
        ])->assertSessionHasNoErrors();
        $this->assertSame(12, $t->fresh()->maxCaseload);

        $this->actingAsAccount($staff)->patch("/ngo/therapists/{$t->therapistID}/toggle");
        $this->assertFalse($t->fresh()->isActive);
        $this->actingAsAccount($this->createAccount())->get('/ngo/therapists')->assertForbidden();
    }

    public function test_each_therapist_tracks_several_children_one_therapist_per_child(): void
    {
        $parent = $this->createAccount();
        $a = $this->createChildAged($parent, 20, 'Aina');
        $b = $this->createChildAged($parent, 22, 'Badrul');
        $lim = $this->therapist();
        $tan = $this->therapist(['fullName' => 'Mr. Tan Wei']);
        $staff = $this->staff();

        $this->actingAsAccount($staff)->post("/ngo/children/{$a->childID}/therapist", ['therapistID' => $lim->therapistID])->assertSessionHas('success');
        $this->actingAsAccount($staff)->post("/ngo/children/{$b->childID}/therapist", ['therapistID' => $lim->therapistID]);
        $this->assertSame(2, $lim->caseloadCount());

        $this->actingAsAccount($staff)->get("/ngo/therapists/{$lim->therapistID}")->assertOk()->assertSee('Aina')->assertSee('Badrul');

        // Moving Aina ends the first assignment and keeps it as history.
        $this->actingAsAccount($staff)->post("/ngo/children/{$a->childID}/therapist", ['therapistID' => $tan->therapistID]);
        $this->assertSame(1, $lim->caseloadCount());
        $this->assertSame(1, $tan->caseloadCount());
        $this->assertSame(2, TherapistAssignment::where('childID', $a->childID)->count());
        $this->actingAsAccount($staff)->get('/ngo/children?therapist=' . $tan->therapistID)->assertSee('Aina')->assertDontSee('Badrul');

        $this->actingAsAccount($staff)->delete("/ngo/children/{$b->childID}/therapist");
        $this->assertSame(0, $lim->caseloadCount());
        $this->actingAsAccount($staff)->get('/ngo/children?therapist=none')->assertSee('Badrul');
    }

    // ---------------------------------------------------------------- follow-ups

    public function test_follow_up_assigns_therapist_and_parent_sees_contact(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20, 'Aina');
        $this->screen($parent, $child, 9);
        $lim = $this->therapist();
        $staff = $this->staff();

        $this->actingAsAccount($staff)->get("/ngo/children/{$child->childID}")->assertSee('high risk. Please book a professional assessment');

        $this->actingAsAccount($staff)->post("/ngo/children/{$child->childID}/follow-up", [
            'message' => 'Please screen Aina again next week. Dr. Lim will call you.',
            'therapistID' => $lim->therapistID,
        ])->assertSessionHas('success');

        $note = Notification::where('type', Notification::TYPE_FOLLOW_UP)->first();
        $this->assertSame($parent->userID, $note->parentID);
        $this->assertSame($child->childID, $note->childID);
        $this->assertSame($lim->therapistID, $note->therapistID);
        $this->assertNotNull($note->screeningResultID);
        $this->assertSame(1, $lim->caseloadCount());

        $this->actingAsAccount($parent)->get('/notifications')
            ->assertOk()->assertSee('Follow-up from the NGO')->assertSee('Dr. Lim Mei Ling')->assertSee('07-5531234')->assertSee('Screen Aina again');

        $this->actingAsAccount($staff)->get("/ngo/children/{$child->childID}")->assertSee('Follow-ups sent')->assertSee('Please screen Aina again next week');
    }

    public function test_follow_up_validation(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20);
        $inactive = $this->therapist(['isActive' => false]);

        $this->actingAsAccount($this->staff())->post("/ngo/children/{$child->childID}/follow-up", ['message' => '', 'therapistID' => $inactive->therapistID])
            ->assertSessionHasErrors(['message', 'therapistID']);
        $this->assertSame(0, Notification::count());
    }

    public function test_parents_cannot_use_ngo_pages(): void
    {
        $parent = $this->createAccount();
        foreach (['/ngo/children', '/ngo/export', '/ngo/report', '/ngo/therapists'] as $url) {
            $this->actingAsAccount($parent)->get($url)->assertForbidden();
        }
    }
}
