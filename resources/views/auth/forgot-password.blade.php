{{-- View Layer: PasswordResetPage, step 1 (UC01 A2) --}}
@extends('layouts.app')
@section('split', '1')
@section('title', __('Forgot password'))
@section('main_class', 'narrow')

@section('content')
<div class="card">
    <a href="{{ route('login') }}">&larr; {{ __('Back to log in') }}</a>
    <h1 style="margin-top:12px">{{ __('Forgot your password?') }}</h1>
    <p class="sub">{{ __('Enter the email you registered with and we will send you a link to set a new password.') }}</p>

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <label for="email">{{ __('Email address') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required
               class="{{ $errors->has('email') ? 'invalid' : '' }}">
        @error('email')<div class="err">{{ $message }}</div>@enderror
        <button class="btn block" type="submit">{{ __('Send reset link') }}</button>
    </form>

    @if (session('dev_link'))
        <p style="word-break:break-all;margin-top:16px">
            <a href="{{ session('dev_link') }}">{{ session('dev_link') }}</a>
        </p>
    @endif
</div>
@endsection
