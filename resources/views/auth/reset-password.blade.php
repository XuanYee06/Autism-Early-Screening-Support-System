{{-- View Layer: PasswordResetPage, step 2 (UC01 A2) --}}
@extends('layouts.app')
@section('split', '1')
@section('title', __('Set a new password'))
@section('main_class', 'narrow')

@section('content')
<div class="card">
    <h1>{{ __('Set a new password') }}</h1>
    <p class="sub">{{ __('Use at least 8 characters with both letters and numbers.') }}</p>

    @error('email')
        <div class="alert e" role="alert">{{ $message }} <a href="{{ route('password.request') }}">{{ __('Request a new link') }}</a></div>
    @enderror

    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">{{ __('Email address') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required>

        <label for="password">{{ __('New password') }}</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required
               class="{{ $errors->has('password') ? 'invalid' : '' }}">
        @error('password')<div class="err">{{ $message }}</div>@enderror

        <label for="password_confirmation">{{ __('Confirm new password') }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

        <button class="btn block" type="submit">{{ __('Update password') }}</button>
    </form>
</div>
@endsection
