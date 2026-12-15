<?php

namespace Tests\Feature;

use App\Http\Controllers\CommunicationController;
use App\Models\CommunicationLog;
use App\Models\PictureCard;
use Database\Seeders\PictureCardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** P003 Communication (UC05, UC06). Run with: vendor/bin/phpunit --filter=CommunicationSubsystemTest */
class CommunicationSubsystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PictureCardSeeder::class);
        Storage::fake('public');
    }

    public function test_board_shows_default_cards_grouped_by_category(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 22, 'Wen Ning');

        $this->actingAsAccount($parent)->get("/communication/{$child->childID}")
            ->assertOk()
            ->assertSeeInOrder(['Basic Needs', 'Eat', 'Feelings', 'Happy', 'Actions', 'People', 'Friend']);

        $this->assertDatabaseHas('communication_boards', ['childID' => $child->childID, 'parentID' => $parent->userID]);
    }

    public function test_selecting_a_category_shows_only_that_category(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 22);

        $this->actingAsAccount($parent)->get("/communication/{$child->childID}?category=Feelings")
            ->assertOk()->assertSee('Happy')->assertDontSee('data-say="I want to eat"', false);
    }

    public function test_tapping_a_card_writes_a_log_entry(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 22);
        $eat = PictureCard::where('cardName', 'Eat')->first();

        $this->actingAsAccount($parent)->postJson("/communication/{$child->childID}/tap", ['cardID' => $eat->cardID])
            ->assertOk()->assertJson(['logged' => true, 'speechText' => 'I want to eat']);

        $log = CommunicationLog::first();
        $this->assertSame('Eat', $log->cardName);
        $this->assertSame('Basic Needs', $log->categoryName);
        $this->assertSame(now()->toDateString(), $log->dateLogged->toDateString());
    }

    public function test_history_lists_taps_of_the_selected_day(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 22);
        $eat = PictureCard::where('cardName', 'Eat')->first();
        $this->actingAsAccount($parent)->postJson("/communication/{$child->childID}/tap", ['cardID' => $eat->cardID]);
        $this->actingAsAccount($parent)->postJson("/communication/{$child->childID}/tap", ['cardID' => $eat->cardID]);

        $this->actingAsAccount($parent)->get("/communication/{$child->childID}/history?date=" . now()->toDateString())
            ->assertOk()->assertSee('2 taps on')->assertSee('Basic Needs');

        $this->actingAsAccount($parent)->get("/communication/{$child->childID}/history?date=" . now()->subDay()->toDateString())
            ->assertOk()->assertSee(CommunicationController::NO_LOGS);
    }

    /** Regression: an unseeded database left the board empty. */
    public function test_board_restores_missing_default_cards_including_new_categories(): void
    {
        PictureCard::query()->delete();
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 22);

        $this->actingAsAccount($parent)->get("/communication/{$child->childID}")
            ->assertOk()->assertSee('Eat')->assertSee('Too loud')->assertSee('Food &amp; Drinks', false)->assertSee('Noodles')->assertSee('Places');
        $this->assertSame(count(config('aac_cards')), PictureCard::where('isCustom', false)->count());

        // Opening it again adds nothing more.
        $this->actingAsAccount($parent)->get("/communication/{$child->childID}")->assertOk();
        $this->assertSame(count(config('aac_cards')), PictureCard::where('isCustom', false)->count());
    }

    public function test_parent_can_upload_a_custom_card_that_only_they_see(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 22);

        $this->actingAsAccount($parent)->post("/communication/{$child->childID}/cards", [
            'cardName' => 'Auntie Mei',
            'categoryName' => 'People',
            'imageFile' => UploadedFile::fake()->image('auntie.png', 200, 200),
            'speechText' => '',
        ])->assertRedirect(route('communication.board', ['childID' => $child->childID, 'category' => 'People']))
          ->assertSessionHas('success', 'Picture card uploaded.');

        $card = PictureCard::where('cardName', 'Auntie Mei')->first();
        $this->assertTrue($card->isCustom);
        $this->assertSame('Auntie Mei', $card->speechText);     // empty text → card name
        Storage::disk('public')->assertExists('picture-cards/' . $parent->userID . '/' . basename($card->imageURL));

        $this->actingAsAccount($parent)->get("/communication/{$child->childID}?category=People")->assertSee('Auntie Mei')->assertSee('My card');

        $other = $this->createAccount();
        $otherChild = $this->createChildAged($other, 22, 'Sofia');
        $this->actingAsAccount($other)->get("/communication/{$otherChild->childID}?category=People")->assertDontSee('Auntie Mei');
        $this->actingAsAccount($other)->postJson("/communication/{$otherChild->childID}/tap", ['cardID' => $card->cardID])->assertNotFound();
    }

    public function test_upload_validation_messages(): void
    {
        $parent = $this->createAccount();
        $child = $this->createChildAged($parent, 22);

        $this->actingAsAccount($parent)->post("/communication/{$child->childID}/cards", [
            'imageFile' => UploadedFile::fake()->image('big.jpg')->size(3000),
        ])->assertSessionHasErrors([
            'cardName' => 'The card name field is required.',
            'categoryName' => 'The category name field is required.',
            'imageFile' => 'The picture must not be larger than 2 MB.',
        ]);

        $this->actingAsAccount($parent)->post("/communication/{$child->childID}/cards", [
            'cardName' => 'Doc', 'categoryName' => 'People',
            'imageFile' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors(['imageFile' => 'The picture must be a JPG, PNG or WebP file.']);

        $this->assertSame(0, PictureCard::where('isCustom', true)->count());
    }

    public function test_parent_cannot_open_another_parents_board_or_history(): void
    {
        $owner = $this->createAccount();
        $child = $this->createChildAged($owner, 22);
        $other = $this->createAccount();

        $this->actingAsAccount($other)->get("/communication/{$child->childID}")->assertNotFound();
        $this->actingAsAccount($other)->get("/communication/{$child->childID}/history")->assertNotFound();
    }
}
