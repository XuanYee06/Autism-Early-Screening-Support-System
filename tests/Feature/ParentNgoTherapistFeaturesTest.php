<?php

namespace Tests\Feature;

use App\Mail\NotificationMail;
use App\Mail\VerifyEmailMail;
use App\Models\ChildCardSetting;
use App\Models\CommunicationLog;
use App\Models\Notification;
use App\Models\PictureCard;
use App\Models\ScreeningTest;
use App\Models\StaffNotification;
use App\Models\Therapist;
use App\Models\User;
use App\Support\EmailVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Notifications (categories, urgency, mark all, restore, preferences, email),
 * email verification, NGO inbox alerts, parent dashboard / compare, AAC board
 * personalisation and the Therapist Portal.
 * Run with: vendor/bin/phpunit --filter=ParentNgoTherapistFeaturesTest
 */
class ParentNgoTherapistFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function screen(User $parent, $child, int $score): ScreeningTest
    {
        $this->actingAsAccount($parent)->post("/screening/{$child->childID}", ['answers' => $this->answersWithScore($score)]);
        $test = ScreeningTest::latest('testID')->first();
        $this->actingAsAccount($parent)->get(route('screening.result', $test->testID));   // creates the reminder

        return $test;
    }

    private function verifiedParent(): User
    {
        $parent = $this->createAccount();
        $parent->emailVerifiedAt = now();
        $parent->save();

        return $parent;
    }

    private function therapistRecord(array $override = []): Therapist
    {
        $t = Therapist::create($override + [
            'fullName' => 'Dr. Lim Mei Ling', 'specialisation' => 'Speech and language therapy',
            'email' => uniqid('t') . '@clinic.my', 'phoneNo' => '07-5531234', 'maxCaseload' => 5,
            'isActive' => true, 'createdAt' => now(),
        ]);
        return $t;
    }

    // ---------------------------------------------------------------- email verification

    public function test_registration_sends_a_verification_email_and_the_link_verifies(): void
    {
        Mail::fake();
        $this->post('/register', [
            'PFName' => 'Siti', 'PLName' => 'Aminah', 'email' => 'siti@example.com', 'phoneNo' => '012-3456789',
            'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertRedirect(route('login'))->assertSessionHas('success');

        $user = User::where('email', 'siti@example.com')->first();
        $this->assertFalse($user->isEmailVerified());
        Mail::assertSent(VerifyEmailMail::class, fn ($m) => $m->hasTo('siti@example.com'));

        $this->get(app(EmailVerifier::class)->link($user))->assertRedirect(route('login'));
        $this->assertTrue($user->fresh()->isEmailVerified());

        // A tampered link is rejected.
        $this->get(route('verification.verify', ['id' => $user->userID, 'hash' => 'x']))->assertForbidden();
    }

    public function test_unverified_parent_sees_a_reminder_and_can_resend(): void
    {
        Mail::fake();
        $parent = $this->createAccount();
        $this->actingAsAccount($parent)->get('/parent/dashboard')->assertOk()->assertSee('Please verify your email address');
        $this->actingAsAccount($parent)->post('/email/verification-notification')->assertRedirect();
        Mail::assertSent(VerifyEmailMail::class);

        $parent->emailVerifiedAt = now();
        $parent->save();
        $this->actingAsAccount($parent)->get('/parent/dashboard')->assertDontSee('Please verify your email address');
    }

    public function test_login_can_require_a_verified_email(): void
    {
        Mail::fake();
        config(['aesss.require_verified_email' => true]);
        $parent = $this->createAccount(User::ROLE_PARENT, 'late@example.com');

        $this->post('/login', ['email' => 'late@example.com', 'password' => 'Secret123', 'role' => 'PARENT'])
            ->assertSessionHasErrors('email')->assertCookieMissing('aesss_token');

        $parent->emailVerifiedAt = now();
        $parent->save();
        $this->post('/login', ['email' => 'late@example.com', 'password' => 'Secret123', 'role' => 'PARENT'])
            ->assertRedirect(route('parent.dashboard'));
    }

    // ---------------------------------------------------------------- parent notifications

    public function test_screening_reminder_has_child_name_category_urgency_and_is_emailed_when_verified(): void
    {
        Mail::fake();
        $parent = $this->verifiedParent();
        $child = $this->createChildAged($parent, 20, 'Aina');
        $this->screen($parent, $child, 9);

        $note = Notification::first();
        $this->assertSame(Notification::TYPE_SCREENING, $note->category());
        $this->assertSame(Notification::URGENT, $note->urgencyLevel());
        $this->assertSame($child->childID, (int) $note->childID);
        $this->assertStringContainsString('Aina', $note->message);
        $this->assertStringContainsString('high risk', $note->message);
        Mail::assertSent(NotificationMail::class, fn ($m) => $m->hasTo($parent->email));

        $this->actingAsAccount($parent)->get('/notifications')->assertOk()
            ->assertSee('Screening reminder for Aina')->assertSee('Urgent')->assertSee('Mark all as read');
    }

    public function test_no_email_for_unverified_parents_or_when_turned_off(): void
    {
        Mail::fake();
        $unverified = $this->createAccount();
        $this->screen($unverified, $this->createChildAged($unverified, 20), 9);
        Mail::assertNothingSent();

        $parent = $this->verifiedParent();
        $this->actingAsAccount($parent)->put('/notifications/preferences', ['email' => '1', 'emailWhich' => 'urgent', 'categories' => ['SCREENING'], 'showInfo' => '1'])
            ->assertRedirect(route('notifications.preferences'));
        $this->assertTrue($parent->fresh()->notificationPreferences()['emailUrgentOnly']);

        $this->screen($parent, $this->createChildAged($parent, 20), 4);       // MEDIUM = important, not urgent
        Mail::assertNothingSent();
        $this->screen($parent, $this->createChildAged($parent, 21), 10);      // HIGH = urgent
        Mail::assertSent(NotificationMail::class, 1);
    }

    public function test_mark_all_as_read_and_restore_deleted_notifications(): void
    {
        $parent = $this->createAccount();
        $this->screen($parent, $this->createChildAged($parent, 20, 'Aina'), 9);
        $this->screen($parent, $this->createChildAged($parent, 21, 'Badrul'), 4);
        $this->assertSame(2, Notification::where('isRead', false)->count());

        $this->actingAsAccount($parent)->patch('/notifications/read-all')->assertRedirect();
        $this->assertSame(0, Notification::where('isRead', false)->count());

        $note = Notification::first();
        $this->actingAsAccount($parent)->delete("/notifications/{$note->notificationID}");
        $this->actingAsAccount($parent)->get('/notifications?tab=deleted')->assertOk()->assertSee('Restore');
        $this->actingAsAccount($parent)->patch("/notifications/{$note->notificationID}/restore")->assertRedirect();
        $this->assertNotNull(Notification::find($note->notificationID));

        // Another parent cannot restore it.
        $other = $this->createAccount();
        $note->delete();
        $this->actingAsAccount($other)->patch("/notifications/{$note->notificationID}/restore")->assertNotFound();
    }

    public function test_ngo_message_can_name_a_child_and_set_urgency(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20, 'Aina');
        $staff = $this->createAccount(User::ROLE_NGO_STAFF);

        $this->actingAsAccount($staff)->post('/ngo/notifications', [
            'parentID' => $parent->userID, 'childID' => $child->childID, 'urgency' => 'IMPORTANT', 'message' => 'Please bring Aina to the centre on Friday.',
        ])->assertSessionHas('success');

        $note = Notification::first();
        $this->assertSame(Notification::TYPE_ANNOUNCEMENT, $note->category());
        $this->assertSame('IMPORTANT', $note->urgency);
        $this->actingAsAccount($parent)->get('/notifications?tab=ANNOUNCEMENT')->assertSee('Message from the NGO about Aina');

        // A child of a different parent is refused.
        $otherChild = $this->createChildAged($this->createAccount(), 20, 'Other');
        $this->actingAsAccount($staff)->post('/ngo/notifications', ['parentID' => $parent->userID, 'childID' => $otherChild->childID, 'message' => 'x'])
            ->assertSessionHasErrors('childID');
    }

    // ---------------------------------------------------------------- NGO inbox

    public function test_ngo_is_alerted_about_new_medium_and_high_risk_results(): void
    {
        $staff = $this->createAccount(User::ROLE_NGO_STAFF);
        $parent = $this->createAccount();
        $this->screen($parent, $this->createChildAged($parent, 20, 'Low'), 1);
        $this->assertSame(0, StaffNotification::count());

        $this->screen($parent, $this->createChildAged($parent, 20, 'Aina'), 9);
        $this->screen($parent, $this->createChildAged($parent, 21, 'Badrul'), 4);
        $this->assertSame(2, StaffNotification::where('userID', $staff->userID)->count());
        $this->assertSame('URGENT', StaffNotification::where('title', 'like', '%Aina%')->value('urgency'));

        $this->actingAsAccount($staff)->get('/ngo/inbox')->assertOk()->assertSee('Aina')->assertSee('Badrul')->assertSee('Mark all as read');
        $this->actingAsAccount($staff)->get('/ngo/dashboard')->assertSee('New alerts');

        $alert = StaffNotification::first();
        $this->actingAsAccount($staff)->post("/ngo/inbox/{$alert->staffNotificationID}/open")->assertRedirect(route('ngo.children.show', $alert->childID));
        $this->assertTrue($alert->fresh()->isRead);

        $this->actingAsAccount($staff)->patch('/ngo/inbox/read-all');
        $this->assertSame(0, StaffNotification::where('isRead', false)->count());
        $this->actingAsAccount($parent)->get('/ngo/inbox')->assertForbidden();
    }

    public function test_ngo_can_sort_by_oldest_screening(): void
    {
        $parent = $this->createAccount();
        $a = $this->createChildAged($parent, 20, 'Aina');
        $b = $this->createChildAged($parent, 20, 'Badrul');
        $this->screen($parent, $a, 1);
        ScreeningTest::query()->update(['dateTaken' => now()->subDays(20)]);
        \App\Models\ScreeningResult::query()->update(['reportDate' => now()->subDays(20)]);
        $this->screen($parent, $b, 1);

        $staff = $this->createAccount(User::ROLE_NGO_STAFF);
        $this->actingAsAccount($staff)->get('/ngo/children?sort=oldest')->assertSeeInOrder(['Aina', 'Badrul']);
        $this->actingAsAccount($staff)->get('/ngo/children?sort=recent')->assertSeeInOrder(['Badrul', 'Aina']);
    }

    // ---------------------------------------------------------------- parent dashboard and compare

    public function test_dashboard_shows_latest_result_eligibility_and_therapist_per_child(): void
    {
        $parent = $this->createAccount();
        $aina = $this->createChildAged($parent, 20, 'Aina');
        $this->createChildAged($parent, 12, 'Badrul');
        $this->screen($parent, $aina, 4);
        $this->screen($parent, $aina, 2);
        $t = $this->therapistRecord(['fullName' => 'Dr. Tan']);
        app(\App\DataAccess\TherapistDA::class)->assign($aina, $t, $this->createAccount(User::ROLE_NGO_STAFF)->userID);

        $this->actingAsAccount($parent)->get('/parent/dashboard')->assertOk()
            ->assertSee('Latest screening result')->assertSee('Previous score 4')
            ->assertSee('Eligible now')->assertSee('Not yet')            // Badrul is 12 months
            ->assertSee('Dr. Tan')->assertSee('Compare with previous')
            ->assertSee('data-tab="child-' . $aina->childID . '"', false);
    }

    public function test_parent_can_compare_two_screenings(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20, 'Aina');
        $first = $this->screen($parent, $child, 6);
        $second = $this->screen($parent, $child, 2);

        $this->actingAsAccount($parent)->get('/reports/compare?child=' . $child->childID)->assertOk()
            ->assertSee('The score went down from 6 to 2')->assertSee('Improved');
        $this->actingAsAccount($parent)->get("/reports/{$second->testID}")->assertSee('Compare results')->assertSee('Understanding this result');

        $other = $this->createAccount();
        $this->actingAsAccount($other)->get('/reports/compare?child=' . $child->childID)->assertRedirect(route('reports.index'));
    }

    // ---------------------------------------------------------------- AAC board

    public function test_aac_board_favourites_hidden_cards_and_frequent_cards(): void
    {
        $parent = $this->createAccount();
        $aina = $this->createChildAged($parent, 20, 'Aina');
        $badrul = $this->createChildAged($parent, 22, 'Badrul');
        $this->actingAsAccount($parent)->get("/communication/{$aina->childID}")->assertOk();   // loads default cards
        $card = PictureCard::where('isCustom', false)->first();
        $other = PictureCard::where('isCustom', false)->skip(1)->first();

        $this->actingAsAccount($parent)->postJson("/communication/{$aina->childID}/cards/{$card->cardID}/favourite")
            ->assertOk()->assertJson(['isFavourite' => true]);
        $this->actingAsAccount($parent)->postJson("/communication/{$aina->childID}/cards/{$other->cardID}/hide")
            ->assertOk()->assertJson(['isHidden' => true]);
        $this->assertTrue(ChildCardSetting::where('childID', $aina->childID)->where('cardID', $other->cardID)->value('isHidden'));
        // Personal to Aina: Badrul's board has no settings.
        $this->assertSame(0, ChildCardSetting::where('childID', $badrul->childID)->count());

        $this->actingAsAccount($parent)->postJson("/communication/{$aina->childID}/tap", ['cardID' => $card->cardID])->assertOk();
        $this->actingAsAccount($parent)->get("/communication/{$aina->childID}")->assertOk()
            ->assertSee('Favourites')->assertSee('Frequently used')->assertSee('1 tap');

        // Another parent cannot change Aina's board.
        $this->actingAsAccount($this->createAccount())->postJson("/communication/{$aina->childID}/cards/{$card->cardID}/favourite")->assertNotFound();
    }

    public function test_parent_can_edit_and_remove_custom_cards_and_limit_them_to_one_child(): void
    {
        $parent = $this->createAccount();
        $aina = $this->createChildAged($parent, 20, 'Aina');
        $badrul = $this->createChildAged($parent, 22, 'Badrul');
        $card = PictureCard::create(['parentID' => $parent->userID, 'cardName' => 'Grandma', 'categoryName' => 'People',
            'imageURL' => '/images/aac/happy.svg', 'speechText' => 'Grandma', 'isCustom' => true]);

        $this->actingAsAccount($parent)->get("/communication/{$aina->childID}/my-cards")->assertOk()->assertSee('Grandma');
        $this->actingAsAccount($parent)->put("/communication/{$aina->childID}/cards/{$card->cardID}", [
            'cardName' => 'Nenek', 'categoryName' => 'People', 'speechText' => 'I want Nenek', 'scope' => 'child',
        ])->assertRedirect(route('communication.cards', $aina->childID));
        $card->refresh();
        $this->assertSame('Nenek', $card->cardName);
        $this->assertSame($aina->childID, (int) $card->childID);

        $this->actingAsAccount($parent)->get("/communication/{$aina->childID}")->assertSee('Nenek');
        $this->actingAsAccount($parent)->get("/communication/{$badrul->childID}")->assertDontSee('Nenek');

        // Tap, then remove: the card leaves the board but the history keeps the name.
        $this->actingAsAccount($parent)->postJson("/communication/{$aina->childID}/tap", ['cardID' => $card->cardID])->assertOk();
        $this->actingAsAccount($parent)->delete("/communication/{$aina->childID}/cards/{$card->cardID}")->assertRedirect();
        $this->assertSoftDeleted('picture_cards', ['cardID' => $card->cardID], null, 'deletedAt');
        $this->actingAsAccount($parent)->get("/communication/{$aina->childID}")->assertDontSee('data-say="I want Nenek"', false);
        $this->assertSame(1, CommunicationLog::where('cardName', 'Nenek')->count());

        // Default cards cannot be edited.
        $default = PictureCard::where('isCustom', false)->first();
        $this->actingAsAccount($parent)->get("/communication/{$aina->childID}/cards/{$default->cardID}/edit")->assertNotFound();
    }

    // ---------------------------------------------------------------- therapists under the NGO

    public function test_ngo_sees_therapist_children_history_and_caseload_report(): void
    {
        $parent = $this->createAccount();
        $aina = $this->createChildAged($parent, 20, 'Aina');
        $test = $this->screen($parent, $aina, 9);
        $staff = $this->createAccount(User::ROLE_NGO_STAFF);
        $t = Therapist::create(['fullName' => 'Dr. Lim Mei Ling', 'specialisation' => 'Speech and language therapy', 'maxCaseload' => 5, 'isActive' => true, 'createdAt' => now()]);
        app(\App\DataAccess\TherapistDA::class)->assign($aina, $t, $staff->userID);

        $this->actingAsAccount($staff)->get("/ngo/therapists/{$t->therapistID}")->assertOk()
            ->assertSee('Aina')->assertSee('Caseload report (PDF)')->assertSee('History');
        $pdf = $this->actingAsAccount($staff)->get("/ngo/therapists/{$t->therapistID}/report.pdf");
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAsAccount($staff)->get("/ngo/children/{$aina->childID}/tests/{$test->testID}.pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // No therapist accounts: the login page has no therapist option.
        $this->get('/login')->assertDontSee('value="THERAPIST"', false);
        $this->actingAsAccount($parent)->get("/ngo/therapists/{$t->therapistID}/report.pdf")->assertForbidden();
    }

    // ---------------------------------------------------------------- parent number, profiles, bulk actions, seeding

    public function test_parent_gets_a_real_life_parent_number_shown_on_profiles(): void
    {
        $parent = $this->createAccount();
        $this->assertMatchesRegularExpression('/^P\d{4}-\d{4}$/', $parent->fresh()->parentNo);

        $this->actingAsAccount($parent)->get('/profile')->assertOk()
            ->assertSee('Aisha binti Rahman')->assertSee($parent->fresh()->parentNo)->assertDontSee('User ID');
        $this->actingAsAccount($parent)->get('/profile/edit')->assertSee($parent->fresh()->parentNo)->assertDontSee('User ID');

        $staff = $this->createAccount(User::ROLE_NGO_STAFF);
        $this->assertNull($staff->fresh()->parentNo);
        $this->actingAsAccount($staff)->get('/staff/profile')->assertOk()
            ->assertSee('NGO Staff')->assertSee($staff->staffNo)->assertDontSee('User ID');
    }

    public function test_parent_can_select_notifications_and_mark_read_delete_or_restore(): void
    {
        $parent = $this->createAccount();
        $this->screen($parent, $this->createChildAged($parent, 20, 'Aina'), 9);
        $this->screen($parent, $this->createChildAged($parent, 21, 'Badrul'), 4);
        $ids = Notification::pluck('notificationID')->all();
        $this->actingAsAccount($parent)->get('/notifications')->assertSee('Select all')->assertSee('Delete selected');

        $this->actingAsAccount($parent)->post('/notifications/bulk', ['action' => 'read', 'ids' => $ids])->assertSessionHas('success');
        $this->assertSame(0, Notification::where('isRead', false)->count());

        $this->actingAsAccount($parent)->post('/notifications/bulk', ['action' => 'delete', 'ids' => $ids]);
        $this->assertSame(0, Notification::count());
        $this->actingAsAccount($parent)->post('/notifications/bulk', ['action' => 'restore', 'ids' => $ids]);
        $this->assertSame(2, Notification::count());

        // Another parent's IDs are ignored.
        $other = $this->createAccount();
        $this->actingAsAccount($other)->post('/notifications/bulk', ['action' => 'delete', 'ids' => $ids]);
        $this->assertSame(2, Notification::count());
        $this->actingAsAccount($parent)->post('/notifications/bulk', ['action' => 'read'])->assertSessionHasErrors('ids');
    }

    public function test_ngo_can_select_inbox_alerts_and_mark_read_or_delete(): void
    {
        $staff = $this->createAccount(User::ROLE_NGO_STAFF);
        $parent = $this->createAccount();
        $this->screen($parent, $this->createChildAged($parent, 20, 'Aina'), 9);
        $this->screen($parent, $this->createChildAged($parent, 21, 'Badrul'), 4);
        $ids = StaffNotification::pluck('staffNotificationID')->all();

        $this->actingAsAccount($staff)->get('/ngo/inbox')->assertSee('Select all');
        $this->actingAsAccount($staff)->post('/ngo/inbox/bulk', ['action' => 'read', 'ids' => $ids]);
        $this->assertSame(0, StaffNotification::where('isRead', false)->count());
        $this->actingAsAccount($staff)->post('/ngo/inbox/bulk', ['action' => 'delete', 'ids' => [$ids[0]]]);
        $this->assertSame(1, StaffNotification::count());
    }

    public function test_detailed_report_tab_and_pdf(): void
    {
        $parent = $this->createAccount();
        $this->screen($parent, $this->createChildAged($parent, 20, 'Aina'), 9);
        $staff = $this->createAccount(User::ROLE_NGO_STAFF);
        $this->actingAsAccount($staff)->get('/ngo/statistics?tab=detailed')->assertOk()
            ->assertSee('Aina')->assertSee('Screening records')->assertSee('GRAND TOTAL');
        $this->actingAsAccount($staff)->get('/ngo/report?period=detailed')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_parent_downloads_all_records_of_each_child(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 20, 'Aina');
        $this->screen($parent, $child, 6);
        $this->screen($parent, $child, 2);
        $this->actingAsAccount($parent)->get('/reports')->assertSee('Download all records by child');

        $pdf = $this->actingAsAccount($parent)->get("/reports/child/{$child->childID}/records");
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $x = $this->actingAsAccount($parent)->get("/reports/child/{$child->childID}/records?format=xlsx");
        $x->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $file = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($file, $x->getContent());
        $zip = new \ZipArchive();
        $zip->open($file);
        foreach (['Summary', 'Screening records', 'Risk distribution', 'Answer distribution', 'Answers by screening'] as $sheet) {
            $this->assertStringContainsString("name=\"{$sheet}\"", $zip->getFromName('xl/workbook.xml'));
        }
        $zip->close();
        @unlink($file);

        $h = \App\Support\ChildHistory::build($child->fresh());
        $this->assertSame(2, $h['summary']['screenings']);
        $this->assertSame(-4, $h['summary']['change']);
        $this->assertSame(1, $h['riskDistribution']['LOW']['count']);

        // Another parent cannot download it.
        $this->actingAsAccount($this->createAccount())->get("/reports/child/{$child->childID}/records")->assertNotFound();
    }

    public function test_seeder_adds_ngo_account_and_therapists(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);      // running twice adds nothing
        $this->assertSame(1, User::where('email', 'ngo.staff@aesss.test')->count());
        $this->assertSame(count(\Database\Seeders\TherapistSeeder::THERAPISTS), Therapist::count());
    }
}
