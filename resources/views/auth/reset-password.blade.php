{{-- View Layer: PasswordResetPage, step 2 (UC01 A2) --}}
@extends('layouts.app')
@section('split', '1')
@section('title', 'Set a new password')
@section('main_class', 'narrow')

@section('content')
<div class="card">
    <h1>Set a new password</h1>
    <p class="sub">Use at least 8 characters with both letters and numbers.</p>

    @error('email')
        <div class="alert e" role="alert">{{ $message }} <a href="{{ route('password.request') }}">Request a new link</a></div>
    @enderror

    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required>

        <label for="password">New password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required
               class="{{ $errors->has('password') ? 'invalid' : '' }}">
        @error('password')<div class="err">{{ $message }}</div>@enderror

        <label for="password_confirmation">Confirm new password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

        <button class="btn block" type="submit">Update password</button>
    </form>
</div>
@endsection
