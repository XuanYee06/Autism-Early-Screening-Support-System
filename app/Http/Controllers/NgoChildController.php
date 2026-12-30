<?php

namespace App\Http\Controllers;

use App\DataAccess\NgoChildDA;
use App\DataAccess\NotificationDA;
use App\DataAccess\TherapistDA;
use App\Models\Child;
use App\Models\Notification;
use App\Models\User;
use App\Support\ReportPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * NGO Admin Portal – children. Search, sort and filter every registered child,
 * open a child's screening records and scores, assign a therapist and send the
 * parent a follow-up notification. Runs behind jwt:NGO_STAFF.
 */
class NgoChildController extends Controller
{
    public const PER_PAGE = 15;

    public function __construct(
        private NgoChildDA $childDA,
        private TherapistDA $therapistDA,
        private NotificationDA $notificationDA,
    ) {
    }

    /** Children list with search, filters and sort (all kept in the URL). */
    public function listChildren(Request $request): View
    {
        $filters = $this->filters($request);
        $page = max(1, (int) $request->query('page', 1));

        return view('ngo.children.index', [
            'rows' => $this->childDA->paginate($filters, self::PER_PAGE, $page, route('ngo.children.index')),
            'filters' => $filters,
            'therapists' => $this->therapistDA->findAll(),
            'sorts' => NgoChildDA::SORTS,
            'riskFilters' => NgoChildDA::RISK_FILTERS,
            'ageFilters' => NgoChildDA::AGE_FILTERS,
        ]);
    }

    /** One child's screening records, scores, therapist and follow-ups. */
    public function showChild(int $childID): View
    {
        $child = $this->childDA->findForRecord($childID);
        abort_if($child === null, 404, 'Child not found');

        $latest = $child->screeningTests->first();
        $therapist = $child->currentAssignment?->therapist;

        return view('ngo.children.show', [
            'child' => $child,
            'latest' => $latest,
            'therapist' => $therapist,
            'therapists' => $this->therapistDA->findActive(),
            'assignmentHistory' => $this->therapistDA->historyForChild($childID),
            'followUps' => Notification::withTrashed()->with('therapist')
                ->where('childID', $childID)->where('type', Notification::TYPE_FOLLOW_UP)
                ->orderByDesc('createdDate')->get(),
            'suggestedMessage' => $this->suggestedMessage($child, $latest?->result?->riskLevel ?? $latest?->riskLevel),
        ]);
    }

    public function assignTherapist(Request $request, int $childID): RedirectResponse
    {
        $child = $this->findChild($childID);
        $data = $request->validate([
            'therapistID' => ['required', 'integer', Rule::exists('therapists', 'therapistID')->where('isActive', true)],
            'notes' => ['nullable', 'string', 'max:255'],
        ], ['therapistID.required' => __('Please choose a therapist'), 'therapistID.exists' => __('Please choose an active therapist')]);

        $therapist = $this->therapistDA->findById((int) $data['therapistID']);
        $this->therapistDA->assign($child, $therapist, $this->staffID($request), $data['notes'] ?? null);

        $note = $therapist->caseloadCount() > $therapist->maxCaseload ? ' Note: this therapist is now above their caseload limit.' : '';

        return back()->with('success', "{$child->Cname} is now tracked by {$therapist->fullName}.{$note}");
    }

    public function unassignTherapist(int $childID): RedirectResponse
    {
        $child = $this->findChild($childID);
        $this->therapistDA->unassign($child);

        return back()->with('success', "The therapist assignment of {$child->Cname} was ended.");
    }

    /**
     * Sends the parent a follow-up notification: a reminder to screen again
     * and/or to get further help. If a therapist is chosen, the child is
     * assigned to that therapist and the parent sees the therapist's contact.
     */
    public function sendFollowUp(Request $request, int $childID): RedirectResponse
    {
        $child = $this->findChild($childID);
        $data = $request->validate([
            'message' => ['required', 'string', 'max:255'],
            'therapistID' => ['nullable', 'integer', Rule::exists('therapists', 'therapistID')->where('isActive', true)],
        ], ['message.required' => __('Please write a message to the parent'), 'therapistID.exists' => __('Please choose an active therapist')]);

        $therapistID = null;
        if (! empty($data['therapistID'])) {
            $therapist = $this->therapistDA->findById((int) $data['therapistID']);
            $this->therapistDA->assign($child, $therapist, $this->staffID($request), 'Assigned with a follow-up notification');
            $therapistID = $therapist->therapistID;
        } else {
            $therapistID = $child->currentAssignment?->therapistID;
        }

        $latest = $child->screeningResults()->orderByDesc('reportDate')->orderByDesc('screeningResultID')->first();
        $notification = new Notification([
            'parentID' => $child->parentID,
            'screeningResultID' => $latest?->screeningResultID,
            'urgency' => $latest?->riskLevel === \App\Models\ScreeningTest::HIGH ? Notification::URGENT : Notification::IMPORTANT,
            'message' => mb_substr(trim($data['message']), 0, 255),
            'createdDate' => now(),
            'isRead' => false,
            'type' => Notification::TYPE_FOLLOW_UP,
            'childID' => $child->childID,
            'therapistID' => $therapistID,
        ]);

        try {
            $saved = $this->notificationDA->saveNotification($notification);
        } catch (\Throwable $e) {
            Log::error('Follow-up notification failed', ['error' => $e->getMessage()]);
            $saved = false;
        }

        if (! $saved) {
            return back()->withInput()->withErrors(['message' => __('The follow-up could not be sent. Please try again.')]);
        }

        return back()->with('success', __('Follow-up sent to ') . ($child->parent?->Pname ?? 'the parent') . '.');
    }

    /** PDF of the child's screening record. */
    public function downloadRecord(int $childID): Response
    {
        $child = $this->childDA->findForRecord($childID);
        abort_if($child === null, 404);
        $t = $child->currentAssignment?->therapist;
        $line = $t ? "{$t->fullName} ({$t->specialisation})" . ($t->phoneNo ? ", tel. {$t->phoneNo}" : '') : null;

        return response(ReportPdf::childRecord($child, $line), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Child_Record_' . Str::slug($child->Cname, '_') . '_' . now()->format('Y-m-d') . '.pdf"',
        ]);
    }

    /** PDF of one screening of the child (the same report the parent gets). */
    public function downloadTest(int $childID, int $testID): Response
    {
        $child = $this->childDA->findForRecord($childID);
        abort_if($child === null, 404);
        $test = $child->screeningTests->firstWhere('testID', $testID);
        abort_if($test === null, 404);
        $t = $child->currentAssignment?->therapist;

        return response(ReportPdf::screeningReport($test, $t ? "Therapist: {$t->fullName} ({$t->specialisation})" : null), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="MCHAT-R_Report_' . Str::slug($child->Cname, '_') . '_' . $test->dateTaken->format('Y-m-d') . '.pdf"',
        ]);
    }

    // -------------------------------------------------------------- helpers

    /** Message the follow-up form starts with; NGO staff can change it. */
    private function suggestedMessage(Child $child, ?string $risk): string
    {
        $name = $child->CFName;

        return match ($risk) {
            'HIGH' => "Follow-up for {$name}: the latest M-CHAT-R screening shows high risk. Please book a professional assessment soon. Our therapist will contact you to arrange support.",
            'MEDIUM' => "Follow-up for {$name}: the latest screening shows medium risk. Please repeat the M-CHAT-R screening and consider a consultation. Our therapist can help with next steps.",
            'LOW' => "Follow-up for {$name}: please continue to monitor development and repeat the M-CHAT-R screening while {$name} is still within 18 to 24 months.",
            default => "Follow-up for {$name}: please complete the M-CHAT-R screening when {$name} is 18 to 24 months old. Contact us if you have any concerns.",
        };
    }

    private function filters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'risk' => array_key_exists($request->query('risk'), NgoChildDA::RISK_FILTERS) ? $request->query('risk') : '',
            'age' => array_key_exists($request->query('age'), NgoChildDA::AGE_FILTERS) ? $request->query('age') : '',
            'therapist' => preg_match('/^(none|\d+)$/', (string) $request->query('therapist')) ? (string) $request->query('therapist') : '',
            'gender' => in_array($request->query('gender'), ['Male', 'Female'], true) ? $request->query('gender') : '',
            'sort' => array_key_exists($request->query('sort'), NgoChildDA::SORTS) ? $request->query('sort') : 'name_asc',
        ];
    }

    private function findChild(int $childID): Child
    {
        $child = Child::with(['parent', 'currentAssignment'])->find($childID);
        abort_if($child === null, 404, 'Child not found');

        return $child;
    }

    private function staffID(Request $request): int
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');

        return (int) $user->userID;
    }
}
