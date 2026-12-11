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

        // Accounts created with Google have no password. Their email is their Google login, so it stays fixed.
        $emailLocked = empty($user->password);

        $details = $request->only(['PFName', 'PLName', 'email', 'phoneNo', 'street', 'city', 'postcode']);
        if ($emailLocked) {
            $details['email'] = $user->email;
        }
        $details['email'] = strtolower(trim((string) ($details['email'] ?? '')));

        $validator = Validator::make($details, [
            'PFName' => ['required', 'string', 'max:50'],
            'PLName' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($user->userID, 'userID')],
            'phoneNo' => ['required', 'regex:/^(\+?6?01)[0-9]-?[0-9]{7,8}$/'],
            'street' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:80'],
            'postcode' => ['required', 'regex:/^\d{5}$/'],
        ], [
            'required' => 'This field is required',
            'email.email' => 'Please enter a valid email address',
            'email.unique' => 'An account with this email address already exists',
            'phoneNo.regex' => 'Please enter a valid Malaysian mobile number, e.g. 012-3456789',
            'postcode.regex' => 'Postcode must be 5 digits, e.g. 81400',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $user->PFName = trim($details['PFName']);
        $user->PLName = trim($details['PLName']);
        $user->email = $details['email'];
        $user->phoneNo = trim($details['phoneNo']);
        $user->street = trim($details['street']);
        $user->city = trim($details['city']);
        $user->postcode = trim($details['postcode']);

        if (! $this->userDA->updateUser($user)) {
            return back()->withErrors(['PFName' => 'The changes could not be saved. Please try again.'])->withInput();
        }

        // Every child's home address is a copy of the parent's, so keep them the same.
        $this->childDA->syncAddressForParent((int) $user->userID, (string) $user->getFullAddress());

        return redirect()->route('profile.show')->with('success', 'Profile updated.');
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