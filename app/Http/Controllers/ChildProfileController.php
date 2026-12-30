<?php

namespace App\Http\Controllers;

use App\DataAccess\ChildDA;
use App\Models\Child;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Domain Layer – <<controller>> ChildProfileController (P001 User Management, UC02 / US002)
 *
 * All routes run behind the jwt:PARENT middleware, so authUser is always a Parent.
 * A parent can only see and change the profiles he or she registered.
 */
class ChildProfileController extends Controller
{
    public const RELATIONSHIPS = ['Mother', 'Father', 'Guardian','Other'];
    public const IC_MESSAGE = 'IC number must follow the format YYMMDD-PB-###G and match the date of birth';
    public const DUPLICATE_MESSAGE = 'A child profile with this IC number already exists';
    public const HAS_RECORDS_MESSAGE = 'This child already has screening or communication records, so the profile cannot be deleted.';

    public function __construct(private ChildDA $childDA)
    {
    }

    // ---------------------------------------------------------------- pages

    /** Parent Portal landing page after login (UC01 postcondition). */
    public function showDashboard(Request $request): View
    {
        return view('parent.dashboard', [
            'children' => $this->getChildren($this->parentID($request)),
            // Latest screenings for the "Recent reports" card.
            'recentTests' => \App\Models\ScreeningTest::with(['child', 'result'])->where('parentID', $this->parentID($request))
                ->orderByDesc('dateTaken')->orderByDesc('testID')->limit(5)->get(),
            // One panel per child: latest result, previous result, eligibility and therapist.
            'overview' => \App\Models\Child::with([
                'screeningTests' => fn ($q) => $q->orderByDesc('dateTaken')->orderByDesc('testID'),
                'screeningTests.result',
                'currentAssignment.therapist',
            ])->where('parentID', $this->parentID($request))->orderBy('CFName')->get(),
        ]);
    }

    /** ChildProfilePage: list of the parent's children. */
    public function listChildren(Request $request): View
    {
        return view('children.index', ['children' => $this->getChildren($this->parentID($request))]);
    }

    public function showAddForm(): View
    {
        return view('children.form', ['child' => null, 'relationships' => self::RELATIONSHIPS, 'options' => config('bppoku')]);
    }

    public function viewChildProfile(Request $request, int $childID): View
    {
        $child = $this->getChildById($childID, $this->parentID($request));
        abort_if($child === null, 404, 'Child not found');

        return view('children.show', ['child' => $child, 'options' => config('bppoku')]);
    }

    public function showEditForm(Request $request, int $childID): View
    {
        $child = $this->getChildById($childID, $this->parentID($request));
        abort_if($child === null, 404, 'Child not found');

        return view('children.form', ['child' => $child, 'relationships' => self::RELATIONSHIPS, 'options' => config('bppoku')]);
    }

    // -------------------------------------------------------------- actions

    /** US002 main flow: add a child profile. */
    public function addChild(Request $request): RedirectResponse
    {
        $parentID = $this->parentID($request);
        $details = $request->only(['CFName', 'CLName', 'childIC', 'DOB', 'gender', 'relationship']);

        $validator = Validator::make($details, [
            'CFName' => ['required', 'string', 'max:50'],
            'CLName' => ['required', 'string', 'max:50'],
            'childIC' => ['required', 'string', 'max:14'],
            'DOB' => ['required', 'date', 'before_or_equal:today'],
            'gender' => ['required', 'in:Male,Female'],
            'relationship' => ['required', 'in:' . implode(',', self::RELATIONSHIPS)],
        ], [
            'required' => __('This field is required'),
            'DOB.before_or_equal' => __('Date of birth cannot be in the future'),
            'gender.in' => __('Please select a gender'),
            'relationship.in' => __('Please select a relationship'),
        ]);

        $validator->after(function ($v) use ($details) {
            if (! $v->errors()->has('childIC') && ! $v->errors()->has('DOB')
                && ! $this->validateIcFormat($details['childIC'] ?? '', $details['DOB'] ?? '')) {
                $v->errors()->add('childIC', __(self::IC_MESSAGE));
            }
        });

        $personal = $this->personalValidator($request);
        if ($validator->fails() | $personal->fails()) {  // "|" so both sets of errors are shown
            return back()->withErrors($validator->errors()->merge($personal->errors()))->withInput();
        }

        $details['childIC'] = self::normaliseIc($details['childIC']);

        if ($this->checkDuplicate($details['childIC'])) {
            // US002 E1
            return back()->withErrors(['childIC' => __(self::DUPLICATE_MESSAGE)])->withInput();
        }

        try {
            $child = $this->createChildProfile($parentID, $details + $personal->validated());
        } catch (QueryException $e) {
            // Unique index on children.childIC catches two parents saving the same IC at once.
            return back()->withErrors(['childIC' => __(self::DUPLICATE_MESSAGE)])->withInput();
        }

        return redirect()->route('children.index')
            ->with('success', __('Child profile saved.'))
            // Tell the parent straight away whether the child can do the M-CHAT-R screening.
            ->with('eligibility', [
                'eligible' => $child->isEligibleForScreening(),
                'text' => "{$child->Cname} is {$child->getAgeInMonths()} months old. " . $child->screeningEligibilityText() . '.',
            ]);
    }

    /** US002 A1: edit an existing profile (name, address, relationship). */
    public function editChild(Request $request, int $childID): RedirectResponse
    {
        $child = $this->getChildById($childID, $this->parentID($request));
        abort_if($child === null, 404, 'Child not found');

        $details = $request->only(['CFName', 'CLName', 'relationship']);
        $validator = Validator::make($details, [
            'CFName' => ['required', 'string', 'max:50'],
            'CLName' => ['required', 'string', 'max:50'],
            'relationship' => ['required', 'in:' . implode(',', self::RELATIONSHIPS)],
        ], [
            'required' => __('This field is required'),
            'relationship.in' => __('Please select a relationship'),
        ]);

        $personal = $this->personalValidator($request);
        if ($validator->fails() | $personal->fails()) {
            return back()->withErrors($validator->errors()->merge($personal->errors()))->withInput();
        }

        if (! $this->updateChildProfile($child, $details, $personal->validated())) {
            return back()->withErrors(['CFName' => __('The changes could not be saved. Please try again.')])->withInput();
        }

        return redirect()->route('children.index')->with('success', __('Changes saved.'));
    }

    /**
     * Delete a child profile after the parent confirms (Figure 6.2.1.9).
     * A child that already has screening or communication records is kept,
     * so other subsystems never lose the child they point to.
     */
    public function deleteChild(Request $request, int $childID): RedirectResponse
    {
        $child = $this->getChildById($childID, $this->parentID($request));
        abort_if($child === null, 404, 'Child not found');

        if ($this->childDA->hasRelatedRecords($childID)) {
            return redirect()->route('children.index')
                ->withErrors(['child' => __(self::HAS_RECORDS_MESSAGE)]);
        }

        if (! $this->childDA->deleteChild($child)) {
            return redirect()->route('children.index')
                ->withErrors(['child' => __('The child profile could not be deleted. Please try again.')]);
        }

        return redirect()->route('children.index')->with('success', __('Child profile deleted.'));
    }

    // -------------------------------------------------------------- helpers

    private function getChildren(int $parentID): Collection
    {
        return $this->childDA->findByParent($parentID)->toBase();
    }

    /** Returns the child only if it belongs to this parent; otherwise null. */
    private function getChildById(int $childID, int $parentID): ?Child
    {
        $child = $this->childDA->findById($childID);

        return ($child !== null && $child->isOwnedBy($parentID)) ? $child : null;
    }

    /**
     * Malaysian IC / MyKid: YYMMDD-PB-###G (12 digits, dashes optional).
     * YYMMDD must be a real date and equal the date of birth; PB cannot be 00.
     */
    protected function validateIcFormat(string $childIC, string $DOB): bool
    {
        $childIC = trim($childIC);
        if (! preg_match('/^(\d{2})(\d{2})(\d{2})-?(\d{2})-?(\d{4})$/', $childIC, $m)) {
            return false;
        }

        [, $yy, $mm, $dd, $pb] = $m;
        if ($pb === '00') {
            return false;
        }

        $dobTime = strtotime($DOB);
        if ($dobTime === false) {
            return false;
        }

        // The century comes from the date of birth, so 25 → 2025, 98 → 1998.
        $year = (int) date('Y', $dobTime);
        if ((int) $yy !== $year % 100) {
            return false;
        }
        if (! checkdate((int) $mm, (int) $dd, $year)) {
            return false;
        }

        return date('md', $dobTime) === $mm . $dd;
    }

    private function checkDuplicate(string $childIC): bool
    {
        return $this->childDA->findByIc($childIC) !== null;
    }

    private function createChildProfile(int $parentID, array $details): Child
    {
        $child = new Child();
        $child->createProfile($details);
        $child->parentID = $parentID;
        $this->childDA->insertChild($child);

        return $child;
    }

    private function updateChildProfile(Child $child, array $details, array $personal): bool
    {
        if (! $child->updateDetails($details['CFName'], $details['CLName'], $details['relationship'])) {
            return false;
        }

        $child->setPersonalDetails($personal);

        return $this->childDA->updateChild($child);
    }

    /** The child's own home address (entered separately from the parent's) and personal details. */
    private function personalValidator(Request $request)
    {
        $input = $request->only(['street', 'city', 'postcode', ...Child::PERSONAL_FIELDS]);
        $input['maritalStatus'] = $input['maritalStatus'] ?? 'Not married';
        $input['numberOfChildren'] = $input['numberOfChildren'] ?? 0;

        $landline = 'regex:/^0\d{1,2}-?\d{6,8}$/';

        return Validator::make($input, [
            'street' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:80'],
            'postcode' => ['required', 'digits:5'],
            'state' => ['required', Rule::in(config('bppoku.states'))],
            'militaryIcNo' => ['nullable', 'alpha_num', 'max:12'],
            'maritalStatus' => ['required', Rule::in(array_keys(config('bppoku.marital_status')))],
            'numberOfChildren' => ['required', 'integer', 'min:0', 'max:30'],
            'homePhone' => ['nullable', $landline],
            'officePhone' => ['nullable', $landline],
            'mobilePhone' => ['nullable', 'regex:/^01\d-?\d{7,8}$/'],
            'email' => ['nullable', 'email', 'max:150'],
        ], [
            'required' => __('This field is required'),
            'in' => __('Please select an option from the list'),
            'postcode.digits' => __('Postcode must be 5 digits, e.g. 81400'),
            'regex' => __('Enter a valid Malaysian phone number, e.g. 012-3456789 or 07-5531234'),
            'email' => __('Enter a valid email address'),
            'militaryIcNo.alpha_num' => __('Use letters and numbers only'),
        ]);
    }

    /** Stores every IC the same way (YYMMDD-PB-###G) so the duplicate check works. */
    public static function normaliseIc(string $childIC): string
    {
        $digits = preg_replace('/\D/', '', $childIC);

        return substr($digits, 0, 6) . '-' . substr($digits, 6, 2) . '-' . substr($digits, 8, 4);
    }

    private function parentID(Request $request): int
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');

        return (int) $user->userID;
    }
}
