<?php

namespace App\Http\Controllers;

use App\DataAccess\ChildDA;
use App\DataAccess\UserDA;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Domain Layer – <<controller>> ProfileController (View Profile)
 *
 * A parent can view and edit their own details (Pname, address, phone, email, children).
 * An NGO staff member can view their own details (staffNo, Sname, email, ID) but not change them.
 * Both pages run behind the jwt middleware, so a user only ever sees their own profile.
 */
class ProfileController extends Controller
{
    public function __construct(private UserDA $userDA, private ChildDA $childDA)
    {
    }

    // ------------------------------------------------------------ parent

    public function showProfile(Request $request): View
    {
        $user = $this->authUser($request);

        return view('profile.show', [
            'user' => $user,
            'children' => $this->childDA->findByParent((int) $user->userID),
        ]);
    }

    public function showEditForm(Request $request): View
    {
        return view('profile.edit', ['user' => $this->authUser($request)]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $this->authUser($request);

        // Parents cannot change their email address: it is never read from the request.
        $details = $request->only(['PFName', 'PLName', 'phoneNo', 'street', 'city', 'postcode', 'state']);

        $validator = Validator::make($details, [
            'PFName' => ['required', 'string', 'max:50'],
            'PLName' => ['required', 'string', 'max:50'],
            'phoneNo' => ['required', 'regex:/^(\+?6?01)[0-9]-?[0-9]{7,8}$/'],
            'street' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:80'],
            'postcode' => ['required', 'regex:/^\d{5}$/'],
            'state' => ['required', Rule::in(config('bppoku.states'))],
        ], [
            'required' => __('This field is required'),
            'phoneNo.regex' => __('Please enter a valid Malaysian mobile number, e.g. 012-3456789'),
            'postcode.regex' => __('Postcode must be 5 digits, e.g. 81400'),
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $user->PFName = trim($details['PFName']);
        $user->PLName = trim($details['PLName']);
        $user->phoneNo = trim($details['phoneNo']);
        $user->street = trim($details['street']);
        $user->city = trim($details['city']);
        $user->postcode = trim($details['postcode']);
        $user->state = $details['state'];

        if (! $this->userDA->updateUser($user)) {
            return back()->withErrors(['PFName' => __('The changes could not be saved. Please try again.')])->withInput();
        }

        return redirect()->route('profile.show')->with('success', __('Profile updated.'));
    }

    // --------------------------------------------------------- NGO staff

    public function showStaffProfile(Request $request): View
    {
        return view('profile.staff', ['user' => $this->authUser($request)]);
    }

    private function authUser(Request $request): User
    {
        return $request->attributes->get('authUser');
    }
}