<?php

namespace Tests\Feature;

use App\Http\Controllers\AnalyticsController;
use App\Models\Notification;
use App\Models\ScreeningResult;
use App\Models\ScreeningTest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** P004 Metrics Signals (UC07, UC08). Run with: vendor/bin/phpunit --filter=MetricsSignalsSubsystemTest */
class MetricsSignalsSubsystemTest extends TestCase
{
    use RefreshDatabase;

    private function screen(User $parent, $child, int $score): ScreeningTest
    {
        $this->actingAsAccount($parent)->post("/screening/{$child->childID}", ['answers' => $this->answersWithScore($score)]);
        $test = ScreeningTest::latest('testID')->first();
        $this->actingAsAccount($parent)->get(route('screening.result', $test->testID));   // triggers the reminder

        return $test;
    }

    public function test_parent_sees_and_marks_own_notification_as_read(): void
    {
        $parent = $this->createAccount();
        $this->screen($parent, $this->createChildAged($parent, 20), 5);   // Medium
        $note = Notification::first();

        $this->actingAsAccount($parent)->get('/parent/dashboard')->assertSee('new screening reminder');
        $this->actingAsAccount($parent)->get('/notifications')
            ->assertOk()->assertSee('medium risk')->assertSee('Mark as read')->assertSee('New');

        $this->actingAsAccount($parent)->patch("/notifications/{$note->notificationID}/read")
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('success', 'Notification marked as read.');
        $this->assertTrue($note->fresh()->getIsRead());
    }

    public function test_parent_cannot_mark_someone_elses_notification(): void
    {
        $owner = $this->createAccount();
        $this->screen($owner, $this->createChildAged($owner, 20), 9);
        $note = Notification::first();

        $this->actingAsAccount($this->createAccount())->patch("/notifications/{$note->notificationID}/read")->assertNotFound();
        $this->assertFalse($note->fresh()->getIsRead());
    }

    public function test_follow_up_scheduler_sends_another_reminder_when_due(): void
    {
        config(['aesss.follow_up_days' => 14, 'aesss.max_follow_ups' => 2]);
        $parent = $this->createAccount();
        $this->screen($parent, $this->createChildAged($parent, 20), 9);

        $this->artisan('aesss:follow-up-reminders')->assertSuccessful();
        $this->assertDatabaseCount('notifications', 1);                 // not due yet

        Notification::query()->update(['createdDate' => now()->subDays(15)]);
        $this->artisan('aesss:follow-up-reminders')->assertSuccessful();
        $this->assertDatabaseCount('notifications', 2);
        $this->assertSame(2, ScreeningResult::first()->followUpCount);

        Notification::query()->update(['createdDate' => now()->subDays(15)]);
        $this->artisan('aesss:follow-up-reminders')->assertSuccessful();
        $this->assertDatabaseCount('notifications', 2);                 // max reached
    }

    public function test_ngo_staff_sees_screening_statistics(): void
    {
        $parent = $this->createAccount();
        $a = $this->createChildAged($parent, 20, 'Adam');
        $b = $this->createChildAged($parent, 22, 'Wen Ning');
        $this->screen($parent, $a, 1);    // Low
        $this->screen($parent, $a, 5);    // Medium (same child again)
        $this->screen($parent, $b, 12);   // High

        $staff = $this->createAccount(User::ROLE_NGO_STAFF);
        $this->actingAsAccount($staff)->get('/ngo/dashboard')->assertOk()->assertSee('View statistics');

        $report = app(AnalyticsController::class)->generateAnalyticsReport();
        $this->assertSame(2, $report['childrenScreened']);
        $this->assertSame(3, $report['totalResults']);
        $this->assertSame(2, $report['mediumOrHigh']);
        $this->assertSame(['count' => 1, 'percent' => 33], $report['distribution']['LOW']);

        $this->actingAsAccount($staff)->get('/ngo/statistics')
            ->assertOk()->assertSee('Children screened')->assertSee('Risk distribution')->assertSee('33%')
            ->assertDontSee('Wen Ning');                                  // totals only
    }

    public function test_statistics_with_no_records_shows_a_message(): void
    {
        $this->actingAsAccount($this->createAccount(User::ROLE_NGO_STAFF))->get('/ngo/statistics')
            ->assertOk()->assertSee(AnalyticsController::NO_RECORDS);
    }

    public function test_parents_cannot_open_the_ngo_statistics(): void
    {
        $this->actingAsAccount($this->createAccount())->get('/ngo/statistics')->assertForbidden();
    }

    public function test_parent_deletes_own_notification(): void
    {
        $parent = $this->createAccount();
        $this->screen($parent, $this->createChildAged($parent, 20), 5);
        $note = Notification::first();

        $this->actingAsAccount($parent)->get('/notifications')->assertOk()->assertSee('Delete');

        $this->actingAsAccount($parent)->delete("/notifications/{$note->notificationID}")
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('success', 'Notification deleted.');

        $this->assertNull(Notification::find($note->notificationID));
        $this->actingAsAccount($parent)->get('/notifications')
            ->assertOk()->assertDontSee('medium risk')->assertSee('No notifications are available.');
    }

    public function test_parent_cannot_delete_someone_elses_notification(): void
    {
        $owner = $this->createAccount();
        $this->screen($owner, $this->createChildAged($owner, 20), 9);
        $note = Notification::first();

        $this->actingAsAccount($this->createAccount())->delete("/notifications/{$note->notificationID}")->assertNotFound();
        $this->assertNotNull(Notification::find($note->notificationID));
    }

    public function test_deleting_a_notification_does_not_trigger_an_early_follow_up(): void
    {
        config(['aesss.follow_up_days' => 14, 'aesss.max_follow_ups' => 3]);
        $parent = $this->createAccount();
        $this->screen($parent, $this->createChildAged($parent, 20), 9);
        $note = Notification::first();

        $this->actingAsAccount($parent)->delete("/notifications/{$note->notificationID}");

        $this->artisan('aesss:follow-up-reminders')->assertSuccessful();
        $this->assertDatabaseCount('notifications', 1);   // no new reminder was created
    }
}
