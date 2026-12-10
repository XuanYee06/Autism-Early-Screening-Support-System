{{-- View Layer: ProfileForm – edit the parent's account details --}}
@extends('layouts.app')
@section('title', 'Edit profile')

@section('content')
<p><a href="{{ route('profile.show') }}">&larr; View Profile</a></p>
<h1>Edit profile</h1>
<p class="sub">Fields marked <span class="req">*</span> are required. The address is optional, but if you fill it in, complete all three parts.</p>

<div class="card">
    <form method="POST" action="{{ route('profile.update') }}" novalidate>
        @csrf
        @method('PUT')

        <label for="userID">User ID</label>
        <input id="userID" value="{{ $user->userID }}" readonly>

        <label for="fullName">Full name <span class="req">*</span></label>
        <input id="fullName" name="fullName" value="{{ old('fullName', $user->fullName) }}" required
               class="{{ $errors->has('fullName') ? 'invalid' : '' }}">
        @error('fullName')<div class="err">{{ $message }}</div>@enderror

        <label for="email">Email address <span class="req">*</span></label>
        @if (empty($user->password))
            <input id="email" value="{{ $user->email }}" readonly>
            <div class="hint">This account signs in with Google, so the email cannot be changed.</div>
        @else
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                   class="{{ $errors->has('email') ? 'invalid' : '' }}">
            @error('email')<div class="err">{{ $message }}</div>@enderror
        @endif

        <label for="phoneNo">Phone number <span class="req">*</span></label>
        <input id="phoneNo" name="phoneNo" type="tel" value="{{ old('phoneNo', $user->phoneNo) }}" placeholder="012-3456789" required
               class="{{ $errors->has('phoneNo') ? 'invalid' : '' }}">
        @error('phoneNo')<div class="err">{{ $message }}</div>@enderror

        <label for="street">Street</label>
        <input id="street" name="street" value="{{ old('street', $user->street) }}"
               class="{{ $errors->has('street') ? 'invalid' : '' }}">
        @error('street')<div class="err">{{ $message }}</div>@enderror

        <div class="grid2">
            <div>
                <label for="city">City</label>
                <input id="city" name="city" value="{{ old('city', $user->city) }}"
                       class="{{ $errors->has('city') ? 'invalid' : '' }}">
                @error('city')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="postcode">Postcode</label>
                <input id="postcode" name="postcode" inputmode="numeric" maxlength="5" value="{{ old('postcode', $user->postcode) }}"
                       class="{{ $errors->has('postcode') ? 'invalid' : '' }}">
                @error('postcode')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>

        <div style="display:flex;gap:12px;margin-top:22px">
            <a class="btn sec" href="{{ route('profile.show') }}">Cancel</a>
            <button class="btn" type="submit">Save changes</button>
        </div>
    </form>
</div>
@endsection