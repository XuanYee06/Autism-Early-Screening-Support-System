<?php

namespace App\Http\Controllers;

use App\DataAccess\ChildDA;
use App\Models\Child;
use App\Models\ChildNextOfKin;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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
    public const NO_ADDRESS_MESSAGE = 'Please add your address in View Profile first. It is used as your child\'s home address.';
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

    public function showAddForm(Request $request): View|RedirectResponse
    {
        $address = $this->parentAddress($request);
        if ($address === null) {
            return redirect()->route('profile.edit')->withErrors(['street' => self::NO_ADDRESS_MESSAGE]);
        }

        return view('children.form', ['child' => null, 'relationships' => self::RELATIONSHIPS, 'address' => $address]
            + $this->bppokuViewData(null, $request));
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

        return view('children.form', ['child' => $child, 'relationships' => self::RELATIONSHIPS, 'address' => $child->address]
            + $this->bppokuViewData($child, $request));
    }

    // -------------------------------------------------------------- actions

    /** US002 main flow: add a child profile. */
    public function addChild(Request $request): RedirectResponse
    {
        $parentID = $this->parentID($request);
        // The child's address is copied from the parent's profile, so the parent must have one.
        $address = $this->parentAddress($request);
        if ($address === null) {
            return redirect()->route('profile.edit')->withErrors(['street' => self::NO_ADDRESS_MESSAGE]);
        }

        $details = $request->only(['CFName', 'CLName', 'childIC', 'DOB', 'gender', 'relationship']);

        $validator = Validator::make($details, [
            'CFName' => ['required', 'string', 'max:50'],
            'CLName' => ['required', 'string', 'max:50'],
            'childIC' => ['required', 'string', 'max:14'],
            'DOB' => ['required', 'date', 'before_or_equal:today'],
            'gender' => ['required', 'in:Male,Female'],
            'relationship' => ['required', 'in:' . implode(',', self::RELATIONSHIPS)],
        ], [
            'required' => 'This field is required',
            'DOB.before_or_equal' => 'Date of birth cannot be in the future',
            'gender.in' => 'Please select a gender',
            'relationship.in' => 'Please select a relationship',
        ]);

        $validator->after(function ($v) use ($details) {
            if (! $v->errors()->has('childIC') && ! $v->errors()->has('DOB')
                && ! $this->validateIcFormat($details['childIC'] ?? '', $details['DOB'] ?? '')) {
                $v->errors()->add('childIC', self::IC_MESSAGE);
            }
        });

        $bppoku = $this->bppokuValidator($request);   // BPPOKU Bahagian A
        if ($validator->fails() | $bppoku->fails()) {  // "|" so both sets of errors are shown
            return back()->withErrors($validator->errors()->merge($bppoku->errors()))->withInput();
        }

        $details['childIC'] = self::normaliseIc($details['childIC']);
        $details['address'] = $address;

        if ($this->checkDuplicate($details['childIC'])) {
            // US002 E1
            return back()->withErrors(['childIC' => self::DUPLICATE_MESSAGE])->withInput();
        }

        try {
            $child = $this->createChildProfile($parentID, $details, $this->bppokuDetails($bppoku));
        } catch (QueryException $e) {
            // Unique index on children.childIC catches two parents saving the same IC at once.
            return back()->withErrors(['childIC' => self::DUPLICATE_MESSAGE])->withInput();
        }

        return redirect()->route('children.index')
            ->with('success', 'Child profile saved.')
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
            'required' => 'This field is required',
            'relationship.in' => 'Please select a relationship',
        ]);

        // BPPOKU Bahagian A. A request that sends none of its fields (e.g. only the
        // name) keeps the stored BPPOKU details; the edit form always sends them.
        $hasBppoku = $request->hasAny([...Child::BPPOKU_FIELDS, 'nextOfKin']);
        $bppoku = $hasBppoku ? $this->bppokuValidator($request) : null;
        if ($validator->fails() | ($bppoku?->fails() ?? false)) {
            $errors = $validator->errors();
            if ($bppoku !== null) {
                $errors->merge($bppoku->errors());
            }

            return back()->withErrors($errors)->withInput();
        }

        if (! $this->updateChildProfile($child, $details, $bppoku ? $this->bppokuDetails($bppoku) : [])) {
            return back()->withErrors(['CFName' => 'The changes could not be saved. Please try again.'])->withInput();
        }

        return redirect()->route('children.index')->with('success', 'Changes saved.');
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
                ->withErrors(['child' => self::HAS_RECORDS_MESSAGE]);
        }

        if (! $this->childDA->deleteChild($child)) {
            return redirect()->route('children.index')
                ->withErrors(['child' => 'The child profile could not be deleted. Please try again.']);
        }

        return redirect()->route('children.index')->with('success', 'Child profile deleted.');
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

    private function createChildProfile(int $parentID, array $details, array $bppoku = []): Child
    {
        $child = new Child();
        $child->createProfile($details);
        $child->parentID = $parentID;
        $child->setBppokuDetails($bppoku);

        // The child and the next of kin are saved together or not at all.
        DB::transaction(function () use ($child, $bppoku) {
            $this->childDA->insertChild($child);
            if (isset($bppoku['nextOfKin'])) {
                $this->childDA->saveNextOfKin($child, $this->makeNextOfKin($bppoku['nextOfKin']));
            }
        });

        return $child;
    }

    private function updateChildProfile(Child $child, array $details, array $bppoku = []): bool
    {
        if (! $child->updateDetails($details['CFName'], $details['CLName'], $details['relationship'])) {
            return false;
        }

        $child->setBppokuDetails($bppoku);

        try {
            return DB::transaction(function () use ($child, $bppoku) {
                $saved = $this->childDA->updateChild($child);
                if (isset($bppoku['nextOfKin'])) {
                    $saved = $this->childDA->saveNextOfKin($child, $this->makeNextOfKin($bppoku['nextOfKin'], $child->nextOfKin)) && $saved;
                }

                return $saved;
            });
        } catch (\Throwable $e) {
            return false;
        }
    }

    // ------------------------------------------- BPPOKU (Pindaan 2019) Bahagian A

    private const BPPOKU_MESSAGES = [
        'required' => 'This field is required',
        'required_if' => 'This field is required',
        'required_unless' => 'This field is required',
        'required_without' => 'Enter a MyKad number or a passport number',
        'in' => 'Please select an option from the list',
        'employerPostcode.digits' => 'Postcode must have 5 digits',
        'nextOfKin.permanentPostcode.digits' => 'Postcode must have 5 digits',
        'nextOfKin.mailingPostcode.digits' => 'Postcode must have 5 digits',
        'regex' => 'Enter a valid Malaysian phone number, e.g. 012-3456789 or 07-5531234',
        'email' => 'Enter a valid email address',
        'militaryIcNo.alpha_num' => 'Use letters and numbers only',
        'nextOfKin.passportNo.alpha_num' => 'Use letters and numbers only',
    ];

    public const NOK_IC_MESSAGE = 'MyKad number must have 12 digits in the format YYMMDD-PB-###G';

    /**
     * Validator for the BPPOKU Bahagian A fields that are not part of the basic
     * child profile: Maklumat Peribadi (items 2, 4–9, 13), Maklumat Pendidikan,
     * Maklumat Pekerjaan and Maklumat Waris Terdekat. Option lists are in config/bppoku.php.
     */
    private function bppokuValidator(Request $request)
    {
        $opt = fn (string $list) => Rule::in(array_keys(config("bppoku.$list")));
        $states = Rule::in(config('bppoku.states'));
        $mobile = 'regex:/^01\d-?\d{7,8}$/';
        $landline = 'regex:/^0\d{1,2}-?\d{6,8}$/';

        $validator = Validator::make($this->bppokuInput($request), [
            // Maklumat Peribadi
            'militaryIcNo' => ['nullable', 'alpha_num', 'max:12'],
            'maritalStatus' => ['required', $opt('marital_status')],
            'numberOfChildren' => ['required', 'integer', 'min:0', 'max:30'],
            'homePhone' => ['nullable', $landline],
            'officePhone' => ['nullable', $landline],
            'mobilePhone' => ['nullable', $mobile],
            'email' => ['nullable', 'email', 'max:150'],
            'state' => ['required', $states],
            // Maklumat Pendidikan
            'educationLevel' => ['required', $opt('education_level')],
            'educationLevelOther' => ['nullable', 'required_if:educationLevel,Other', 'string', 'max:100'],
            'fieldOfStudy' => ['nullable', 'string', 'max:100'],
            'institutionName' => ['nullable', 'string', 'max:150'],
            // Maklumat Pekerjaan
            'employmentSector' => ['required', $opt('employment_sector')],
            'employmentStatus' => ['required', $opt('employment_status')],
            'occupation' => ['nullable', 'required_unless:employmentSector,Not applicable', 'string', 'max:100'],
            'employerName' => ['nullable', 'string', 'max:150'],
            'employerPhone' => ['nullable', $landline],
            'employerAddress' => ['nullable', 'string', 'max:255'],
            'employerCity' => ['nullable', 'string', 'max:60'],
            'employerPostcode' => ['nullable', 'digits:5'],
            'employerState' => ['nullable', $states],
            'incomeRange' => ['nullable', $opt('income_range')],
            'otherIncomeSource' => ['nullable', 'string', 'max:150'],
            'seekingEmployment' => ['required', 'boolean'],
            // Maklumat Waris Terdekat
            'nextOfKin' => ['required', 'array'],
            'nextOfKin.icNo' => ['nullable', 'required_without:nextOfKin.passportNo', 'string', 'max:14'],
            'nextOfKin.passportNo' => ['nullable', 'alpha_num', 'max:20'],
            'nextOfKin.fullName' => ['required', 'string', 'max:100'],
            'nextOfKin.nationality' => ['required', $opt('nationality')],
            'nextOfKin.nationalityOther' => ['nullable', 'required_if:nextOfKin.nationality,Other', 'string', 'max:60'],
            'nextOfKin.relationship' => ['required', $opt('relationship')],
            'nextOfKin.relationshipOther' => ['nullable', 'required_if:nextOfKin.relationship,Other', 'string', 'max:60'],
            'nextOfKin.occupation' => ['nullable', 'string', 'max:100'],
            'nextOfKin.monthlyIncome' => ['nullable', $opt('income_range')],
            'nextOfKin.permanentAddress' => ['required', 'string', 'max:255'],
            'nextOfKin.permanentPostcode' => ['required', 'digits:5'],
            'nextOfKin.permanentCity' => ['required', 'string', 'max:60'],
            'nextOfKin.permanentState' => ['required', $states],
            'nextOfKin.homePhone' => ['nullable', $landline],
            'nextOfKin.officePhone' => ['nullable', $landline],
            'nextOfKin.mobilePhone' => ['required', $mobile],
            'nextOfKin.email' => ['nullable', 'email', 'max:150'],
            'nextOfKin.mailingAddress' => ['required', 'string', 'max:255'],
            'nextOfKin.mailingPostcode' => ['required', 'digits:5'],
            'nextOfKin.mailingCity' => ['required', 'string', 'max:60'],
            'nextOfKin.mailingState' => ['required', $states],
        ], self::BPPOKU_MESSAGES, ['numberOfChildren' => 'number of children']);

        // Next of kin MyKad: 12 digits, a real date, place-of-birth code not 00.
        $validator->after(function ($v) use ($validator) {
            $ic = trim((string) ($validator->getData()['nextOfKin']['icNo'] ?? ''));
            if ($ic === '' || $v->errors()->has('nextOfKin.icNo')) {
                return;
            }
            if (! preg_match('/^(\d{2})(\d{2})(\d{2})-?(\d{2})-?(\d{4})$/', $ic, $m)
                || $m[4] === '00' || ! checkdate((int) $m[2], (int) $m[3], 2000 + (int) $m[1])) {
                $v->errors()->add('nextOfKin.icNo', self::NOK_IC_MESSAGE);
            }
        });

        return $validator;
    }

    /**
     * The BPPOKU part of the request, with the defaults a young child usually has.
     * "Same as permanent address" copies the next of kin's permanent address to
     * the mailing address.
     */
    private function bppokuInput(Request $request): array
    {
        $input = $request->only([...Child::BPPOKU_FIELDS, 'nextOfKin']);
        $input['maritalStatus'] = $input['maritalStatus'] ?? 'Not married';
        $input['numberOfChildren'] = $input['numberOfChildren'] ?? 0;
        $input['educationLevel'] = $input['educationLevel'] ?? 'No schooling';
        $input['employmentSector'] = $input['employmentSector'] ?? 'Not applicable';
        $input['employmentStatus'] = $input['employmentStatus'] ?? 'Not working';
        $input['seekingEmployment'] = $input['seekingEmployment'] ?? '0';

        $nok = (array) ($input['nextOfKin'] ?? []);
        $nok['nationality'] = $nok['nationality'] ?? 'Malaysia';
        if (! empty($nok['mailingSameAsPermanent'])) {
            foreach (['Address', 'Postcode', 'City', 'State'] as $part) {
                $nok['mailing' . $part] = $nok['permanent' . $part] ?? null;
            }
        }
        unset($nok['mailingSameAsPermanent']);
        $input['nextOfKin'] = $nok;

        return $input;
    }

    /** Validated BPPOKU data; the next of kin's MyKad is stored as YYMMDD-PB-###G. */
    private function bppokuDetails($validator): array
    {
        $data = $validator->validated();
        if (! empty($data['nextOfKin']['icNo'])) {
            $data['nextOfKin']['icNo'] = self::normaliseIc($data['nextOfKin']['icNo']);
        }

        return $data;
    }

    private function makeNextOfKin(array $details, ?ChildNextOfKin $existing = null): ChildNextOfKin
    {
        $nextOfKin = $existing ?? new ChildNextOfKin();
        $nextOfKin->setDetails($details);

        return $nextOfKin;
    }

    /**
     * Option lists and next-of-kin values for the form. For a new profile the
     * next of kin is pre-filled from the parent's account.
     */
    private function bppokuViewData(?Child $child, Request $request): array
    {
        if ($child !== null) {
            $nextOfKin = $child->nextOfKin?->toArray() ?? [];
        } else {
            /** @var User $parent */
            $parent = $request->attributes->get('authUser');
            $nextOfKin = [
                'fullName' => $parent->Pname,
                'email' => $parent->email,
                'mobilePhone' => $parent->phoneNo,
                'nationality' => 'Malaysia',
                'permanentAddress' => $parent->street,
                'permanentCity' => $parent->city,
                'permanentPostcode' => $parent->postcode,
            ];
        }

        return ['options' => config('bppoku'), 'nextOfKin' => $nextOfKin];
    }

    /** Stores every IC the same way (YYMMDD-PB-###G) so the duplicate check works. */
    public static function normaliseIc(string $childIC): string
    {
        $digits = preg_replace('/\D/', '', $childIC);

        return substr($digits, 0, 6) . '-' . substr($digits, 6, 2) . '-' . substr($digits, 8, 4);
    }

    /** The parent's address as one line, or null until it has been entered in View Profile. */
    private function parentAddress(Request $request): ?string
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');

        return $user->getFullAddress();
    }

    private function parentID(Request $request): int
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');

        return (int) $user->userID;
    }
}
