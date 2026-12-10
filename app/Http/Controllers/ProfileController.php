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
 * Domain Layer – <<controller>> ProfileController (a parent's own account details).
 * Runs behind jwt:PARENT, so a parent can only see and change their own profile.
 */
class ProfileController extends Controller
{
    public function __construct(private UserDA $userDA, private ChildDA $childDA)
    {
    }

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

        $details = $request->only(['fullName', 'email', 'phoneNo', 'street', 'city', 'postcode']);
        if ($emailLocked) {
            $details['email'] = $user->email;
        }
        $details['email'] = strtolower(trim((string) ($details['email'] ?? '')));

        $validator = Validator::make($details, [
            'fullName' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($user->userID, 'userID')],
            'phoneNo' => ['required', 'regex:/^(\+?6?01)[0-9]-?[0-9]{7,8}$/'],
            'street' => ['nullable', 'string', 'max:150', 'required_with:city,postcode'],
            'city' => ['nullable', 'string', 'max:80', 'required_with:street,postcode'],
            'postcode' => ['nullable', 'regex:/^\d{5}$/', 'required_with:street,city'],
        ], [
            'required' => 'This field is required',
            'required_with' => 'Please complete the whole address (street, city and postcode)',
            'email.email' => 'Please enter a valid email address',
            'email.unique' => 'An account with this email address already exists',
            'phoneNo.regex' => 'Please enter a valid Malaysian mobile number, e.g. 012-3456789',
            'postcode.regex' => 'Postcode must be 5 digits, e.g. 81400',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $user->fullName = trim($details['fullName']);
        $user->email = $details['email'];
        $user->phoneNo = trim($details['phoneNo']);
        $user->street = filled($details['street'] ?? null) ? trim($details['street']) : null;
        $user->city = filled($details['city'] ?? null) ? trim($details['city']) : null;
        $user->postcode = filled($details['postcode'] ?? null) ? trim($details['postcode']) : null;

        if (! $this->userDA->updateUser($user)) {
            return back()->withErrors(['fullName' => 'The changes could not be saved. Please try again.'])->withInput();
        }

        return redirect()->route('profile.show')->with('success', 'Profile updated.');
    }

    private function authUser(Request $request): User
    {
        return $request->attributes->get('authUser');
    }
}