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
                ->withErrors(['child' => 'Please register a child profile first']);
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
        $shown = in_array($selected, $categories, true) ? [$selected] : $categories;

        $groups = [];
        foreach ($shown as $category) {
            $groups[$category] = $this->selectCategory($category, $child->parentID);
        }

        return view('communication.board', [
            'child' => $child,
            'categories' => $categories,
            'selected' => in_array($selected, $categories, true) ? $selected : null,
            'groups' => $groups,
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
        if ($card === null || ! $card->isVisibleTo($parentID)) {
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
        ], [
            'imageFile.required' => 'Please choose a picture.',
            'imageFile.mimes' => 'The picture must be a JPG, PNG or WebP file.',
            'imageFile.max' => 'The picture must not be larger than ' . ($maxKb / 1024) . ' MB.',
            'categoryName.in' => 'Please select a category.',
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
            ]);
        } catch (\Throwable $e) {
            Log::error('Picture card upload failed', ['error' => $e->getMessage()]);

            return back()->withErrors(['upload' => self::UPLOAD_ERROR])->withInput();
        }

        return redirect()
            ->route('communication.board', ['childID' => $childID, 'category' => $request->input('categoryName')])
            ->with('success', 'Picture card uploaded.');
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

    // -------------------------------------------------------------- helpers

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
