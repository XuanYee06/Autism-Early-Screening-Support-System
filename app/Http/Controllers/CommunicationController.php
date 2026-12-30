<?php

namespace App\Http\Controllers;

use App\DataAccess\ChildDA;
use App\DataAccess\CommunicationBoardDA;
use App\DataAccess\CommunicationLogDA;
use App\DataAccess\PictureCardDA;
use App\Models\Child;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Domain Layer – <<controller>> CommunicationController (P003 Communication, UC05 / UC06)
 *
 * Runs behind jwt:PARENT. Method names follow Table 4.13 and the flow follows
 * SD007 (Communicate) and SD008 (View Log).
 *
 * playAudio() runs in the browser (resources/views/communication/board.blade.php)
 * with the Web Speech API, as Table 3.1 says, so the sound starts the moment the
 * card is tapped. The browser then calls tapCard() to record the tap.
 */
class CommunicationController extends Controller
{
    public const UPLOAD_ERROR = 'The picture card could not be uploaded. Please try again.';
    public const NO_LOGS = 'No records available for this date';

    public function __construct(
        private ChildDA $childDA,
        private PictureCardDA $cardDA,
        private CommunicationLogDA $logDA,
        private CommunicationBoardDA $boardDA,
    ) {
    }

    /** Child list with "View history" and "Open board" (Figure 6.2.3.1). */
    public function displayChildList(Request $request): View|RedirectResponse
    {
        $children = $this->childDA->findByParent($this->parentID($request));
        if ($children->isEmpty()) {
            return redirect()->route('children.create')
                ->withErrors(['child' => __('Please register a child profile first')]);
        }

        return view('communication.children', ['children' => $children]);
    }

    /**
     * AAC Board view (Figures 6.2.3.2–6.2.3.4). With ?category=..., shows only that
     * category (selectCategory); otherwise all categories, grouped.
     */
    public function openAACBoard(Request $request, int $childID): View
    {
        $child = $this->ownChildOrFail($request, $childID);
        $this->boardDA->findOrCreateForChild($child);

        // Refill the default cards if they are missing (e.g. database migrated without --seed).
        try {
            $this->cardDA->ensureDefaultCards();
        } catch (\Throwable $e) {
            Log::error('Default picture cards could not be restored', ['error' => $e->getMessage()]);
        }

        $categories = $this->categories();
        $selected = $request->query('category');
        $favouritesTab = $selected === 'favourites';
        $shown = in_array($selected, $categories, true) ? [$selected] : ($favouritesTab ? [] : $categories);

        // Personalised board: this child's favourites, hidden cards and child-only custom cards.
        $cards = $this->cardDA->boardCards($child);

        $groups = [];
        foreach ($shown as $category) {
            $groups[$category] = $cards->where('categoryName', $category)->values();
        }

        // Frequently used: most tapped cards in the last 30 days (still on the board and not hidden).
        $frequent = collect();
        try {
            foreach ($this->logDA->frequentCardIDs($child->childID) as $cardID => $taps) {
                $card = $cards->firstWhere('cardID', $cardID);
                if ($card !== null && ! $card->isHidden) {
                    $card->setAttribute('taps', $taps);
                    $frequent->push($card);
                }
            }
        } catch (\Throwable $e) {
            Log::error('Frequently used cards could not be loaded', ['error' => $e->getMessage()]);
        }

        return view('communication.board', [
            'child' => $child,
            'categories' => $categories,
            'selected' => in_array($selected, $categories, true) || $favouritesTab ? $selected : null,
            'groups' => $groups,
            'favourites' => $cards->where('isFavourite', true)->where('isHidden', false)->values(),
            'frequent' => $frequent,
            'hiddenCount' => $cards->where('isHidden', true)->count(),
        ]);
    }

    /** Cards of one category for this parent (default cards + own custom cards). */
    public function selectCategory(string $categoryName, int $parentID)
    {
        return $this->cardDA->getCardsByCategory($categoryName, $parentID);
    }

    /** Called by the board page after the audio has started. Records the tap. */
    public function tapCard(Request $request, int $childID): JsonResponse
    {
        $child = $this->ownChildOrFail($request, $childID);
        $parentID = $this->parentID($request);

        $card = $this->cardDA->findById((int) $request->input('cardID'));
        if ($card === null || ! $card->isVisibleTo($parentID) || ! $card->isVisibleOnBoard($child)) {
            return response()->json(['logged' => false, 'message' => 'Card not found'], 404);
        }

        $logged = $this->recordClick($child, $parentID, $card, now());

        return response()->json(['logged' => $logged, 'speechText' => $card->speechText], $logged ? 200 : 500);
    }

    public function recordClick(Child $child, int $parentID, $card, \DateTimeInterface $clickTimestamp): bool
    {
        try {
            return $this->logDA->createLogEntry($child->childID, $parentID, $card, $clickTimestamp) > 0;
        } catch (\Throwable $e) {
            Log::error('Communication log could not be saved', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /** Add Picture Card form (Figure 6.2.3.5). */
    public function showUploadForm(Request $request, int $childID): View
    {
        return view('communication.upload', [
            'child' => $this->ownChildOrFail($request, $childID),
            'categories' => $this->categories(),
        ]);
    }

    /** US005 A2: upload a custom picture card (Figures 6.2.3.6–6.2.3.7). */
    public function uploadPictureCard(Request $request, int $childID): RedirectResponse
    {
        $this->ownChildOrFail($request, $childID);
        $parentID = $this->parentID($request);
        $maxKb = (int) config('aesss.card_max_kb', 2048);

        $validator = Validator::make($request->all(), [
            'cardName' => ['required', 'string', 'max:100'],
            'categoryName' => ['required', 'in:' . implode(',', $this->categories())],
            'imageFile' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:' . $maxKb],
            'speechText' => ['nullable', 'string', 'max:255'],
            'scope' => ['nullable', 'in:all,child'],
        ], [
            'imageFile.required' => __('Please choose a picture.'),
            'imageFile.mimes' => __('The picture must be a JPG, PNG or WebP file.'),
            'imageFile.max' => __('The picture must not be larger than ') . ($maxKb / 1024) . ' MB.',
            'categoryName.in' => __('Please select a category.'),
        ], [
            'cardName' => 'card name',
            'categoryName' => 'category name',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $cardName = trim($request->input('cardName'));
        $speechText = trim((string) $request->input('speechText')) ?: $cardName;

        try {
            $disk = config('aesss.card_disk', 'public');
            $path = $request->file('imageFile')->store('picture-cards/' . $parentID, $disk);
            if ($path === false) {
                throw new \RuntimeException('Storage returned false');
            }

            $this->cardDA->insertCard([
                'parentID' => $parentID,
                'cardName' => $cardName,
                'categoryName' => $request->input('categoryName'),
                'imageURL' => Storage::disk($disk)->url($path),
                'audioPrompt' => 'web-speech',          // spoken in the browser from speechText
                'speechText' => $speechText,
                'isCustom' => true,
                // "Only on this child's board" or on all of the parent's children's boards.
                'childID' => $request->input('scope') === 'child' ? $childID : null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Picture card upload failed', ['error' => $e->getMessage()]);

            return back()->withErrors(['upload' => self::UPLOAD_ERROR])->withInput();
        }

        return redirect()
            ->route('communication.board', ['childID' => $childID, 'category' => $request->input('categoryName')])
            ->with('success', __('Picture card uploaded.'));
    }

    /** Communication History (Figure 6.2.3.8): the cards tapped on one day. */
    public function getLogs(Request $request, int $childID): View
    {
        $child = $this->ownChildOrFail($request, $childID);

        $date = $request->query('date', now()->toDateString());
        try {
            $date = Carbon::parse($date)->toDateString();
        } catch (\Throwable $e) {
            $date = now()->toDateString();
        }

        $logs = collect();
        $error = null;
        try {
            $logs = $this->logDA->retrieveLogs($child->childID, $date);
        } catch (\Throwable $e) {
            // US006 E1
            $error = 'The communication log could not be loaded. Please refresh the page or try again later.';
        }

        return view('communication.history', [
            'child' => $child,
            'date' => $date,
            'logs' => $logs,
            'error' => $error,
        ]);
    }

    // -------------------------------------------------------------- personalise the board

    /** Star / unstar a card on this child's board (AJAX or form). */
    public function toggleFavourite(Request $request, int $childID, int $cardID): JsonResponse|RedirectResponse
    {
        [$child, $card] = $this->boardCard($request, $childID, $cardID);
        $current = (bool) $this->cardDA->settingFor($child, $card)?->isFavourite;
        $value = $this->cardDA->setFavourite($child, $card, $request->has('value') ? $request->boolean('value') : ! $current);

        return $request->expectsJson()
            ? response()->json(['cardID' => $card->cardID, 'isFavourite' => $value])
            : back()->with('success', $value ? __('Added to favourites.') : __('Removed from favourites.'));
    }

    /** Hide / show a card on this child's board (AJAX or form). */
    public function toggleHidden(Request $request, int $childID, int $cardID): JsonResponse|RedirectResponse
    {
        [$child, $card] = $this->boardCard($request, $childID, $cardID);
        $current = (bool) $this->cardDA->settingFor($child, $card)?->isHidden;
        $value = $this->cardDA->setHidden($child, $card, $request->has('value') ? $request->boolean('value') : ! $current);

        return $request->expectsJson()
            ? response()->json(['cardID' => $card->cardID, 'isHidden' => $value])
            : back()->with('success', $value ? __('Card hidden from this board.') : __('Card shown on this board.'));
    }

    /** "My picture cards": the parent's custom cards with edit and remove. */
    public function manageCards(Request $request, int $childID): View
    {
        $child = $this->ownChildOrFail($request, $childID);

        return view('communication.cards', [
            'child' => $child,
            'cards' => $this->cardDA->customCardsOf($this->parentID($request)),
            'children' => $this->childDA->findByParent($this->parentID($request))->keyBy('childID'),
        ]);
    }

    public function showEditCard(Request $request, int $childID, int $cardID): View
    {
        $child = $this->ownChildOrFail($request, $childID);
        $card = $this->ownCardOrFail($request, $cardID);

        return view('communication.upload', [
            'child' => $child,
            'categories' => $this->categories(),
            'card' => $card,
        ]);
    }

    public function updateCard(Request $request, int $childID, int $cardID): RedirectResponse
    {
        $this->ownChildOrFail($request, $childID);
        $card = $this->ownCardOrFail($request, $cardID);
        $parentID = $this->parentID($request);
        $maxKb = (int) config('aesss.card_max_kb', 2048);

        $validator = Validator::make($request->all(), [
            'cardName' => ['required', 'string', 'max:100'],
            'categoryName' => ['required', 'in:' . implode(',', $this->categories())],
            'imageFile' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:' . $maxKb],
            'speechText' => ['nullable', 'string', 'max:255'],
            'scope' => ['nullable', 'in:all,child'],
        ], [
            'imageFile.mimes' => __('The picture must be a JPG, PNG or WebP file.'),
            'imageFile.max' => __('The picture must not be larger than ') . ($maxKb / 1024) . ' MB.',
            'categoryName.in' => __('Please select a category.'),
        ], ['cardName' => 'card name', 'categoryName' => 'category name']);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $cardName = trim($request->input('cardName'));
        $details = [
            'cardName' => $cardName,
            'categoryName' => $request->input('categoryName'),
            'speechText' => trim((string) $request->input('speechText')) ?: $cardName,
            'childID' => $request->input('scope') === 'child' ? ($card->childID ?? $childID) : null,
        ];

        try {
            if ($request->hasFile('imageFile')) {
                $disk = config('aesss.card_disk', 'public');
                $path = $request->file('imageFile')->store('picture-cards/' . $parentID, $disk);
                if ($path === false) {
                    throw new \RuntimeException('Storage returned false');
                }
                $details['imageURL'] = Storage::disk($disk)->url($path);
            }
            $this->cardDA->updateCard($card, $details);
        } catch (\Throwable $e) {
            Log::error('Picture card update failed', ['error' => $e->getMessage()]);

            return back()->withErrors(['upload' => __('The picture card could not be saved. Please try again.')])->withInput();
        }

        return redirect()->route('communication.cards', $childID)->with('success', __('Picture card updated.'));
    }

    public function removeCard(Request $request, int $childID, int $cardID): RedirectResponse
    {
        $this->ownChildOrFail($request, $childID);
        $card = $this->ownCardOrFail($request, $cardID);
        $this->cardDA->removeCard($card);

        return redirect()->route('communication.cards', $childID)->with('success', __('":name" was removed from your boards. Past history still shows it.', ['name' => $card->cardName]));
    }

    // -------------------------------------------------------------- helpers

    /** The child and a card that can be shown on the child's board. */
    private function boardCard(Request $request, int $childID, int $cardID): array
    {
        $child = $this->ownChildOrFail($request, $childID);
        $card = $this->cardDA->findById($cardID);
        abort_if($card === null || ! $card->isVisibleOnBoard($child), 404, 'Card not found');

        return [$child, $card];
    }

    /** A custom card of this parent (default cards cannot be edited or removed). */
    private function ownCardOrFail(Request $request, int $cardID): \App\Models\PictureCard
    {
        $card = $this->cardDA->findById($cardID);
        abort_if($card === null || ! $card->isOwnedBy($this->parentID($request)), 404, 'Card not found');

        return $card;
    }

    private function categories(): array
    {
        return (array) config('aesss.card_categories');
    }

    /** A parent can only use the board and log of their own child (US006 security rule). */
    private function ownChildOrFail(Request $request, int $childID): Child
    {
        $child = $this->childDA->findById($childID);
        abort_if($child === null || ! $child->isOwnedBy($this->parentID($request)), 404, 'Child not found');

        return $child;
    }

    private function parentID(Request $request): int
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');

        return (int) $user->userID;
    }
}
