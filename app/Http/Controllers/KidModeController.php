<?php

namespace App\Http\Controllers;

use App\DataAccess\ChildDA;
use App\DataAccess\CommunicationBoardDA;
use App\DataAccess\CommunicationLogDA;
use App\DataAccess\PictureCardDA;
use App\Models\Child;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Domain Layer – <<controller>> KidModeController (P003 Communication, Child Mode)
 *
 * Child Mode lets the child use the picture board alone:
 *  1. The parent sets it up once (a 4-digit PIN) on the "Child Mode" page. This part
 *     runs behind jwt:PARENT.
 *  2. The child opens /play/{token} from the Home-screen icon. The link has a secret
 *     token, so no login is needed. It shows only the board, nothing else.
 *  3. Only the parent PIN leaves Child Mode. The parent can turn it off or make a new
 *     link at any time, and the old link stops working.
 *
 * The play, tap and exit routes are public but only work with a valid token and only
 * for that one child. Taps are saved to the normal communication log, so history and
 * statistics keep working. An urgent card (for example Help) also creates a
 * notification for the parent.
 */
class KidModeController extends Controller
{
    public function __construct(
        private ChildDA $childDA,
        private PictureCardDA $cardDA,
        private CommunicationLogDA $logDA,
        private CommunicationBoardDA $boardDA,
    ) {
    }

    // ================================================================ parent: set up

    /** The parent's Child Mode page: PIN, link, Home-screen steps, turn off. */
    public function settings(Request $request, int $childID): View
    {
        $child = $this->ownChildOrFail($request, $childID);

        return view('communication.childmode', [
            'child' => $child,
            'on' => $child->kidToken !== null,
            'hasPin' => $child->kidPin !== null,
            'playUrl' => $child->kidToken ? route('kid.play', $child->kidToken) : null,
            'lang' => $child->kidLang ?: app()->getLocale(),
        ]);
    }

    /** Saves the PIN and language. The first save also creates the link (turns Child Mode on). */
    public function save(Request $request, int $childID): RedirectResponse
    {
        $child = $this->ownChildOrFail($request, $childID);
        $needPin = $child->kidPin === null;

        $data = $request->validate([
            'pin' => [$needPin ? 'required' : 'nullable', 'digits:4', 'confirmed'],
            'lang' => ['required', 'in:en,ms,zh'],
        ], [
            'pin.required' => __('Please choose a 4-digit PIN.'),
            'pin.digits' => __('The PIN must be exactly 4 numbers.'),
            'pin.confirmed' => __('The two PINs do not match.'),
        ]);

        $child->forceFill(['kidLang' => $data['lang']]);
        if (! empty($data['pin'])) {
            $child->kidPin = Hash::make($data['pin']);
        }
        if ($child->kidToken === null) {
            $child->kidToken = $this->newToken();
        }
        $child->save();

        return redirect()->route('kid.settings', $childID)->with('success', __('Child Mode is ready.'));
    }

    /** Turns Child Mode off: the link and the saved PIN stop working. */
    public function disable(Request $request, int $childID): RedirectResponse
    {
        $child = $this->ownChildOrFail($request, $childID);
        $child->forceFill(['kidToken' => null, 'kidPin' => null])->save();

        return redirect()->route('kid.settings', $childID)->with('success', __('Child Mode is turned off. The old link no longer works.'));
    }

    /** Makes a new link. Use it if a device is lost or given away. */
    public function renew(Request $request, int $childID): RedirectResponse
    {
        $child = $this->ownChildOrFail($request, $childID);
        abort_if($child->kidToken === null, 404);
        $child->forceFill(['kidToken' => $this->newToken()])->save();

        return redirect()->route('kid.settings', $childID)->with('success', __('New link created. Open it on the child\'s device again. The old link no longer works.'));
    }

    // ================================================================ child: the board

    public function play(string $token): View
    {
        $child = $this->childByToken($token);
        app()->setLocale($child->kidLang ?: app()->getLocale());
        $this->boardDA->findOrCreateForChild($child);
        try {
            $this->cardDA->ensureDefaultCards();
        } catch (\Throwable $e) {
            Log::error('Default picture cards could not be restored', ['error' => $e->getMessage()]);
        }

        $cards = $this->cardDA->boardCards($child)->where('isHidden', false)->values();
        $quick = $cards->where('isFavourite', true)->values();
        if ($quick->isEmpty()) {
            $quick = $cards->where('categoryName', 'Basic Needs')->take(6)->values();
        }

        return view('communication.kid', [
            'child' => $child,
            'token' => $token,
            'categories' => (array) config('aesss.card_categories'),
            'cards' => $cards,
            'quick' => $quick,
            'urgent' => (array) config('aesss.kid_urgent_cards', []),
            'locale' => app()->getLocale(),
        ]);
    }

    /** Saves one tap. The browser may send a time (taps made offline are sent later). */
    public function tap(Request $request, string $token): JsonResponse
    {
        $child = $this->childByToken($token);
        $card = $this->cardDA->findById((int) $request->input('cardID'));
        if ($card === null || ! $card->isVisibleOnBoard($child)) {
            return response()->json(['logged' => false, 'message' => 'Card not found'], 404);
        }

        $at = $this->clientTime($request->input('at'));

        try {
            $this->logDA->createLogEntry($child->childID, (int) $child->parentID, $card, $at);
        } catch (\Throwable $e) {
            Log::error('Child Mode tap could not be saved', ['error' => $e->getMessage()]);

            return response()->json(['logged' => false], 500);
        }

        $this->alertParentIfUrgent($child, $card, $at);

        return response()->json(['logged' => true]);
    }

    /** Leaves Child Mode: only with the parent PIN. */
    public function exit(Request $request, string $token): RedirectResponse
    {
        $child = $this->childByToken($token);
        $pin = (string) $request->input('pin');

        if ($child->kidPin === null || ! Hash::check($pin, $child->kidPin)) {
            return redirect()->route('kid.play', $token)
                ->withErrors(['pin' => __('Wrong PIN. Please try again.')])
                ->with('askPin', true);
        }

        return redirect()->route('communication.board', $child->childID);
    }

    // ================================================================ install as an app (PWA)

    public function manifest(string $token): JsonResponse
    {
        $child = $this->childByToken($token);
        $start = route('kid.play', $token, false);

        return response()->json([
            'id' => $start,
            'name' => 'AESSS Board – ' . $child->CFName,
            'short_name' => Str::limit($child->CFName, 12, ''),
            'description' => 'Picture board for ' . $child->CFName,
            'start_url' => $start,
            'scope' => $start,
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#F4F7FB',
            'theme_color' => '#1E4799',
            'icons' => [
                ['src' => asset('pwa/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('pwa/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('pwa/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }

    /** The service worker keeps the board and its pictures on the device, so it works offline. */
    public function serviceWorker(string $token): Response
    {
        $this->childByToken($token);
        $start = route('kid.play', $token, false);

        $js = <<<JS
const START = '{$start}';
const PAGE = 'aesss-kid-page-v1';
const IMG = 'aesss-kid-img-v1';

self.addEventListener('install', function (e) {
    e.waitUntil(caches.open(PAGE).then(function (c) { return c.add(START); }).catch(function () {}));
    self.skipWaiting();
});
self.addEventListener('activate', function (e) {
    e.waitUntil(self.clients.claim());
});
self.addEventListener('fetch', function (e) {
    const r = e.request;
    if (r.method !== 'GET') return;
    const u = new URL(r.url);
    if (r.mode === 'navigate' && u.pathname === START) {
        e.respondWith(fetch(r).then(function (res) {
            if (res.ok) { const copy = res.clone(); caches.open(PAGE).then(function (c) { c.put(START, copy); }); }
            return res;
        }).catch(function () { return caches.match(START); }));
        return;
    }
    if (r.destination === 'image') {
        e.respondWith(caches.match(r).then(function (hit) {
            return hit || fetch(r).then(function (res) {
                if (res.ok) { const copy = res.clone(); caches.open(IMG).then(function (c) { c.put(r, copy); }); }
                return res;
            });
        }));
    }
});
JS;

        return response($js, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Service-Worker-Allowed' => $start,
            'Cache-Control' => 'no-cache',
        ]);
    }

    // ================================================================ helpers

    /** Creates a notification for the parent when the child taps an urgent card (at most once per few minutes). */
    private function alertParentIfUrgent(Child $child, $card, Carbon $at): void
    {
        try {
            $urgent = array_map('mb_strtolower', (array) config('aesss.kid_urgent_cards', []));
            if (! in_array(mb_strtolower((string) $card->cardName), $urgent, true)) {
                return;
            }
            // Only for fresh taps. A tap that was saved offline hours ago is not an alert.
            if ($at->lt(now()->subMinutes(15))) {
                return;
            }
            $gap = (int) config('aesss.kid_alert_minutes', 10);
            if ($child->kidAlertAt !== null && Carbon::parse($child->kidAlertAt)->gt(now()->subMinutes($gap))) {
                return;
            }

            $child->forceFill(['kidAlertAt' => now()])->save();
            Notification::create([
                'parentID' => $child->parentID,
                'childID' => $child->childID,
                'message' => $child->CFName . ' tapped "' . $card->cardName . '" on the communication board at ' . $at->format('g:i A') . '. Please check on your child.',
                'createdDate' => now(),
                'isRead' => false,
                'type' => Notification::TYPE_CHILD_ALERT,
                'urgency' => Notification::URGENT,
            ]);
        } catch (\Throwable $e) {
            Log::error('Child Mode alert could not be created', ['error' => $e->getMessage()]);
        }
    }

    /** The tap time sent by the browser, kept between 7 days ago and now. */
    private function clientTime(mixed $value): Carbon
    {
        try {
            $t = $value ? Carbon::parse((string) $value) : now();
        } catch (\Throwable $e) {
            return now();
        }

        return ($t->gt(now()) || $t->lt(now()->subDays(7))) ? now() : $t;
    }

    private function childByToken(string $token): Child
    {
        $child = Child::where('kidToken', $token)->first();
        abort_if($child === null, 404);

        return $child;
    }

    private function newToken(): string
    {
        do {
            $token = Str::random(48);
        } while (Child::where('kidToken', $token)->exists());

        return $token;
    }

    private function ownChildOrFail(Request $request, int $childID): Child
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');
        $child = $this->childDA->findById($childID);
        abort_if($child === null || ! $child->isOwnedBy((int) $user->userID), 404, 'Child not found');

        return $child;
    }
}
