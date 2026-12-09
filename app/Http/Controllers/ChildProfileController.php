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
use Illuminate\View\View;

/**
 * Domain Layer – <<controller>> ChildProfileController (P001 User Management, UC02 / US002)
 *
 * All routes run behind the jwt:PARENT middleware, so authUser is always a Parent.
 * A parent can only see and change the profiles he or she registered.
 */
class ChildProfileController extends Controller
{
    public const RELATIONSHIPS = ['Mother', 'Father', 'Guardian', 'Grandparent', 'Other'];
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
        return view('parent.dashboard', ['children' => $this->getChildren($this->parentID($request))]);
    }

    /** ChildProfilePage: list of the parent's children. */
    public function listChildren(Request $request): View
    {
        return view('children.index', ['children' => $this->getChildren($this->parentID($request))]);
    }

    public function showAddForm(): View
    {
        return view('children.form', ['child' => null, 'relationships' => self::RELATIONSHIPS]);
    }

    public function viewChildProfile(Request $request, int $childID): View
    {
        $child = $this->getChildById($childID, $this->parentID($request));
        abort_if($child === null, 404, 'Child not found');

        return view('children.show', ['child' => $child]);
    }

    public function showEditForm(Request $request, int $childID): View
    {
        $child = $this->getChildById($childID, $this->parentID($request));
        abort_if($child === null, 404, 'Child not found');

        return view('children.form', ['child' => $child, 'relationships' => self::RELATIONSHIPS]);
    }

    // -------------------------------------------------------------- actions

    /** US002 main flow: add a child profile. */
    public function addChild(Request $request): RedirectResponse
    {
        $parentID = $this->parentID($request);
        $details = $request->only(['childName', 'ic', 'dateOfBirth', 'gender', 'address', 'relationship']);

        $validator = Validator::make($details, [
            'childName' => ['required', 'string', 'max:100'],
            'ic' => ['required', 'string', 'max:14'],
            'dateOfBirth' => ['required', 'date', 'before_or_equal:today'],
            'gender' => ['required', 'in:Male,Female'],
            'address' => ['required', 'string', 'max:255'],
            'relationship' => ['required', 'in:' . implode(',', self::RELATIONSHIPS)],
        ], [
            'required' => 'This field is required',
            'dateOfBirth.before_or_equal' => 'Date of birth cannot be in the future',
            'gender.in' => 'Please select a gender',
            'relationship.in' => 'Please select a relationship',
        ]);

        $validator->after(function ($v) use ($details) {
            if (! $v->errors()->has('ic') && ! $v->errors()->has('dateOfBirth')
                && ! $this->validateIcFormat($details['ic'] ?? '', $details['dateOfBirth'] ?? '')) {
                $v->errors()->add('ic', self::IC_MESSAGE);
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $details['ic'] = self::normaliseIc($details['ic']);

        if ($this->checkDuplicate($details['ic'])) {
            // US002 E1
            return back()->withErrors(['ic' => self::DUPLICATE_MESSAGE])->withInput();
        }

        try {
            $this->createChildProfile($parentID, $details);
        } catch (QueryException $e) {
            // Unique index on children.ic catches two parents saving the same IC at once.
            return back()->withErrors(['ic' => self::DUPLICATE_MESSAGE])->withInput();
        }

        return redirect()->route('children.index')->with('success', 'Child profile saved.');
    }

    /** US002 A1: edit an existing profile (name, address, relationship). */
    public function editChild(Request $request, int $childID): RedirectResponse
    {
        $child = $this->getChildById($childID, $this->parentID($request));
        abort_if($child === null, 404, 'Child not found');

        $details = $request->only(['childName', 'address', 'relationship']);
        $validator = Validator::make($details, [
            'childName' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'relationship' => ['required', 'in:' . implode(',', self::RELATIONSHIPS)],
        ], [
            'required' => 'This field is required',
            'relationship.in' => 'Please select a relationship',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        if (! $this->updateChildProfile($child, $details)) {
            return back()->withErrors(['childName' => 'The changes could not be saved. Please try again.'])->withInput();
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
    protected function validateIcFormat(string $ic, string $dateOfBirth): bool
    {
        $ic = trim($ic);
        if (! preg_match('/^(\d{2})(\d{2})(\d{2})-?(\d{2})-?(\d{4})$/', $ic, $m)) {
            return false;
        }

        [, $yy, $mm, $dd, $pb] = $m;
        if ($pb === '00') {
            return false;
        }

        $dobTime = strtotime($dateOfBirth);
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

    private function checkDuplicate(string $ic): bool
    {
        return $this->childDA->findByIc($ic) !== null;
    }

    private function createChildProfile(int $parentID, array $details): Child
    {
        $child = new Child();
        $child->createProfile($details);
        $child->parentID = $parentID;
        $this->childDA->insertChild($child);

        return $child;
    }

    private function updateChildProfile(Child $child, array $details): bool
    {
        if (! $child->updateDetails($details['childName'], $details['address'], $details['relationship'])) {
            return false;
        }

        return $this->childDA->updateChild($child);
    }

    /** Stores every IC the same way (YYMMDD-PB-###G) so the duplicate check works. */
    public static function normaliseIc(string $ic): string
    {
        $digits = preg_replace('/\D/', '', $ic);

        return substr($digits, 0, 6) . '-' . substr($digits, 6, 2) . '-' . substr($digits, 8, 4);
    }

    private function parentID(Request $request): int
    {
        /** @var User $user */
        $user = $request->attributes->get('authUser');

        return (int) $user->userID;
    }
}
