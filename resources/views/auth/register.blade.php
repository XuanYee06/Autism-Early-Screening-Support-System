{{-- View Layer: RegisterPage (UC01) --}}
@extends('layouts.app')
@section('split', '1')
@section('title', __('Create account'))
@section('main_class', 'narrow')

@section('content')
<div class="card">
    <h1>{{ __('Create a parent account') }}</h1>
    <p class="sub">{{ __('NGO staff accounts are set up by the NGO, so this form is for parents only.') }}</p>

    <form method="POST" action="{{ route('register.submit') }}" novalidate>
        @csrf
        @foreach ([
            ['PFName', 'First name', 'text', 'given-name'],
            ['PLName', 'Last name', 'text', 'family-name'],
            ['email', 'Email address', 'email', 'email'],
            ['phoneNo', 'Phone number', 'tel', 'tel'],
        ] as [$field, $label, $type, $ac])
            <label for="{{ $field }}">{{ __($label) }} <span class="req">*</span></label>
            <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field) }}" autocomplete="{{ $ac }}"
                   class="{{ $errors->has($field) ? 'invalid' : '' }}" required>
            @error($field)<div class="err">{{ $message }}</div>@enderror
        @endforeach

        <label for="password">{{ __('Password') }} <span class="req">*</span></label>
        <input id="password" name="password" type="password" autocomplete="new-password"
               class="{{ $errors->has('password') ? 'invalid' : '' }}" required>
        @if ($errors->has('password'))<div class="err">{{ $errors->first('password') }}</div>@else<div class="hint">{{ __('At least 8 characters, with letters and numbers.') }}</div>@endif

        <label for="password_confirmation">{{ __('Confirm password') }} <span class="req">*</span></label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

        <button class="btn block" type="submit">{{ __('Register') }}</button>
    </form>

    <div class="or">{{ __('or') }}</div>
    <a class="btn sec block" style="margin-top:14px" href="{{ route('google.redirect') }}">{{ __('Sign up with Google') }}</a>
    <p style="text-align:center;margin-top:20px">{{ __('Already have an account?') }} <a href="{{ route('login') }}"><b>{{ __('Log in') }}</b></a></p>
</div>
@endsection
