<?php

namespace App\Http\Controllers;

use App\DataAccess\NgoChildDA;
use App\DataAccess\TherapistDA;
use App\Models\Therapist;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * NGO Admin Portal – therapists. NGO staff add the NGO's therapists, see each
 * therapist's caseload and assign children to them. Runs behind jwt:NGO_STAFF.
 */
class TherapistController extends Controller
{
    public function __construct(private TherapistDA $therapistDA, private NgoChildDA $childDA)
    {
    }

    public function listTherapists(): View
    {
        return view('ngo.therapists.index', ['therapists' => $this->therapistDA->findAll()]);
    }

    public function showTherapist(int $therapistID): View
    {
        $therapist = $this->therapistDA->findById($therapistID);
        abort_if($therapist === null, 404);

        $rows = $this->childDA->search(['therapist' => (string) $therapistID, 'sort' => 'risk']);
        $unassigned = $this->childDA->search(['therapist' => 'none', 'sort' => 'risk']);

        return view('ngo.therapists.show', ['therapist' => $therapist, 'rows' => $rows, 'unassigned' => $unassigned]);
    }

    public function showAddForm(): View
    {
        return view('ngo.therapists.form', ['therapist' => null, 'specialisations' => Therapist::SPECIALISATIONS]);
    }

    public function addTherapist(Request $request): RedirectResponse
    {
        $details = $request->validate($this->rules(null), $this->messages());
        $therapist = $this->therapistDA->insertTherapist($details, $this->staffID($request));

        return redirect()->route('ngo.therapists.show', $therapist->therapistID)->with('success', __('Therapist added.'));
    }

    public function showEditForm(int $therapistID): View
    {
        $therapist = $this->therapistDA->findById($therapistID);
        abort_if($therapist === null, 404);

        return view('ngo.therapists.form', ['therapist' => $therapist, 'specialisations' => Therapist::SPECIALISATIONS]);
    }

    public function editTherapist(Request $request, int $therapistID): RedirectResponse
    {
        $therapist = $this->therapistDA->findById($therapistID);
        abort_if($therapist === null, 404);

        $this->therapistDA->updateTherapist($therapist, $request->validate($this->rules($therapist), $this->messages()));

        return redirect()->route('ngo.therapists.show', $therapistID)->with('success', __('Changes saved.'));
    }

    /** Deactivate / reactivate. An inactive therapist keeps their history but gets no new children. */
    public function toggleTherapist(int $therapistID): RedirectResponse
    {
        $therapist = $this->therapistDA->findById($therapistID);
        abort_if($therapist === null, 404);

        $this->therapistDA->setActive($therapist, ! $therapist->isActive);

        return back()->with('success', $therapist->isActive ? 'Therapist reactivated.' : 'Therapist deactivated. Their children stay assigned until you move them.');
    }

    private function rules(?Therapist $therapist): array
    {
        return [
            'fullName' => ['required', 'string', 'max:100'],
            'specialisation' => ['required', Rule::in(Therapist::SPECIALISATIONS)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('therapists', 'email')->ignore($therapist?->therapistID, 'therapistID')],
            'phoneNo' => ['nullable', 'regex:/^0\d{1,2}-?\d{6,8}$/'],
            'centre' => ['nullable', 'string', 'max:150'],
            'maxCaseload' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }

    private function messages(): array
    {
        return [
            'required' => __('This field is required'),
            'phoneNo.regex' => __('Enter a valid Malaysian phone number, e.g. 012-3456789'),
            'email.unique' => __('Another therapist already uses this email'),
        ];
    }

    /** PDF caseload report for one therapist: the children they track, latest results and change. */
    public function downloadCaseload(int $therapistID): \Illuminate\Http\Response
    {
        $therapist = $this->therapistDA->findById($therapistID);
        abort_if($therapist === null, 404);
        $rows = $this->childDA->search(['therapist' => (string) $therapistID, 'sort' => 'risk']);
        $name = 'Caseload_Report_' . \Illuminate\Support\Str::slug($therapist->fullName, '_') . '_' . now()->format('Ymd') . '.pdf';

        return response(\App\Support\ReportPdf::therapistCaseload($therapist, $rows), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    private function staffID(Request $request): int
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');

        return (int) $user->userID;
    }
}
