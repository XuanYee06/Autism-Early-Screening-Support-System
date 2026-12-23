<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\CommunicationLog;
use App\Models\Notification;
use App\Models\PictureCard;
use Database\Seeders\PictureCardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** P003 Child Mode: the child uses the board alone. Run: php artisan test --filter=ChildModeTest */
class ChildModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PictureCardSeeder::class);
    }

    private function turnOn(): array
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 22, 'Ilham');
        $this->actingAsAccount($parent)->post("/communication/{$child->childID}/child-mode", [
            'pin' => '1234', 'pin_confirmation' => '1234', 'lang' => 'en',
        ])->assertRedirect("/communication/{$child->childID}/child-mode");

        return [$parent, $child->fresh()];
    }

    public function test_parent_turns_on_child_mode_with_a_pin(): void
    {
        [, $child] = $this->turnOn();

        $this->assertNotNull($child->kidToken);
        $this->assertNotSame('1234', $child->kidPin);           // stored as a hash
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('1234', $child->kidPin));
    }

    public function test_pin_must_be_four_numbers_and_match(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 22);

        $this->actingAsAccount($parent)->post("/communication/{$child->childID}/child-mode", ['pin' => '12', 'pin_confirmation' => '12', 'lang' => 'en'])
            ->assertSessionHasErrors('pin');
        $this->actingAsAccount($parent)->post("/communication/{$child->childID}/child-mode", ['pin' => '1234', 'pin_confirmation' => '4321', 'lang' => 'en'])
            ->assertSessionHasErrors('pin');
        $this->assertNull($child->fresh()->kidToken);
    }

    public function test_child_opens_the_board_without_logging_in(): void
    {
        [, $child] = $this->turnOn();

        $this->get('/play/' . $child->kidToken)->assertOk()
            ->assertSee('Hi, Ilham')->assertSee('Quick needs')->assertSee('I want to eat', false)
            ->assertDontSee('Parent Portal');                   // no menus, no portal pages
        $this->get('/play/' . $child->kidToken . '/manifest.webmanifest')->assertOk()->assertJsonPath('display', 'standalone');
        $this->get('/play/' . $child->kidToken . '/sw.js')->assertOk()->assertHeader('Service-Worker-Allowed');
    }

    public function test_wrong_token_is_not_found(): void
    {
        $this->turnOn();
        $this->get('/play/' . str_repeat('a', 48))->assertNotFound();
    }

    public function test_a_tap_is_saved_in_the_normal_log_and_history(): void
    {
        [, $child] = $this->turnOn();
        $eat = PictureCard::where('cardName', 'Eat')->first();

        $this->postJson("/play/{$child->kidToken}/tap", ['cardID' => $eat->cardID])->assertOk()->assertJson(['logged' => true]);

        $log = CommunicationLog::first();
        $this->assertSame('Eat', $log->cardName);
        $this->assertSame($child->childID, (int) $log->childID);
    }

    public function test_a_tap_saved_offline_keeps_its_own_time(): void
    {
        [, $child] = $this->turnOn();
        $eat = PictureCard::where('cardName', 'Eat')->first();
        $at = now()->subHours(3)->toIso8601String();

        $this->postJson("/play/{$child->kidToken}/tap", ['cardID' => $eat->cardID, 'at' => $at])->assertOk();

        $this->assertEqualsWithDelta(now()->subHours(3)->timestamp, CommunicationLog::first()->clickTimestamp->timestamp, 5);
    }

    public function test_urgent_card_alerts_the_parent_once_in_a_short_time(): void
    {
        [$parent, $child] = $this->turnOn();
        $help = PictureCard::where('cardName', 'Help')->first();

        $this->postJson("/play/{$child->kidToken}/tap", ['cardID' => $help->cardID])->assertOk();
        $this->postJson("/play/{$child->kidToken}/tap", ['cardID' => $help->cardID])->assertOk();

        $this->assertSame(1, Notification::where('parentID', $parent->userID)->where('type', Notification::TYPE_CHILD_ALERT)->count());
        $this->actingAsAccount($parent)->get('/notifications')->assertOk()->assertSee('needs you');
    }

    public function test_normal_card_does_not_alert(): void
    {
        [, $child] = $this->turnOn();
        $eat = PictureCard::where('cardName', 'Eat')->first();

        $this->postJson("/play/{$child->kidToken}/tap", ['cardID' => $eat->cardID])->assertOk();

        $this->assertSame(0, Notification::count());
    }

    public function test_only_the_right_pin_leaves_child_mode(): void
    {
        [, $child] = $this->turnOn();

        $this->post("/play/{$child->kidToken}/exit", ['pin' => '0000'])
            ->assertRedirect("/play/{$child->kidToken}")->assertSessionHasErrors('pin');
        $this->post("/play/{$child->kidToken}/exit", ['pin' => '1234'])
            ->assertRedirect("/communication/{$child->childID}");
    }

    public function test_turning_off_or_renewing_stops_the_old_link(): void
    {
        [$parent, $child] = $this->turnOn();
        $old = $child->kidToken;

        $this->actingAsAccount($parent)->post("/communication/{$child->childID}/child-mode/renew")->assertRedirect();
        $this->get("/play/{$old}")->assertNotFound();

        $new = $child->fresh()->kidToken;
        $this->get("/play/{$new}")->assertOk();

        $this->actingAsAccount($parent)->delete("/communication/{$child->childID}/child-mode")->assertRedirect();
        $this->get("/play/{$new}")->assertNotFound();
        $this->assertNull($child->fresh()->kidPin);
    }

    public function test_another_parent_cannot_set_up_child_mode_for_this_child(): void
    {
        [, $child] = $this->turnOn();
        $other = $this->createAccount();

        $this->actingAsAccount($other)->get("/communication/{$child->childID}/child-mode")->assertNotFound();
    }

    public function test_hidden_cards_are_not_shown_to_the_child(): void
    {
        [$parent, $child] = $this->turnOn();
        $eat = PictureCard::where('cardName', 'Eat')->first();
        $this->actingAsAccount($parent)->postJson("/communication/{$child->childID}/cards/{$eat->cardID}/hide")->assertOk();

        $this->get('/play/' . $child->kidToken)->assertOk()->assertDontSee('data-say="I want to eat"', false);
    }

    public function test_parent_pages_still_open(): void
    {
        [$parent, $child] = $this->turnOn();

        $this->actingAsAccount($parent)->get('/communication')->assertOk()->assertSee('Start Child Mode');
        $this->actingAsAccount($parent)->get("/communication/{$child->childID}")->assertOk()->assertSee('Child Mode');
        $this->actingAsAccount($parent)->get("/communication/{$child->childID}/child-mode")->assertOk()->assertSee('Open Child Mode now');
        $this->actingAsAccount($parent)->get('/notifications/preferences')->assertOk();
    }
}
