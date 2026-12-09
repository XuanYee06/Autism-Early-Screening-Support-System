{{-- View Layer: LoginPage (UC01) --}}
@extends('layouts.app')
@section('title', 'Log in')
@section('main_class', 'narrow')

@section('content')
<div class="card">
    <h1>Log in</h1>
    <p class="sub">Select your role, then log in. You will be taken to your own portal.</p>

    @if ($errors->any())
        <div class="alert e" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login.submit') }}" novalidate>
        @csrf
        @php($role = old('role', 'PARENT'))
        <label>I am a</label>
        <div class="seg" role="radiogroup">
            <label class="{{ $role === 'PARENT' ? 'on' : '' }}"><input type="radio" name="role" value="PARENT" {{ $role === 'PARENT' ? 'checked' : '' }}> Parent</label>
            <label class="{{ $role === 'NGO_STAFF' ? 'on' : '' }}"><input type="radio" name="role" value="NGO_STAFF" {{ $role === 'NGO_STAFF' ? 'checked' : '' }}> NGO Staff</label>
        </div>

        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required
               class="{{ $errors->has('email') ? 'invalid' : '' }}">

        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required
               class="{{ $errors->has('password') ? 'invalid' : '' }}">

        <div class="row" style="margin-top:10px">
            <span></span>
            <a href="{{ route('password.request') }}">Forgot password?</a>
        </div>
        <button class="btn block" type="submit">Log in</button>
    </form>

    <div class="or">or</div>
    <a class="btn sec block" style="margin-top:14px" href="{{ route('google.redirect') }}">Sign in with Google</a>

    <p style="text-align:center;margin-top:20px">New parent? <a href="{{ route('register') }}"><b>Create an account</b></a></p>
</div>
<script>
    // Highlight the chosen role button.
    document.querySelectorAll('.seg input').forEach(function (r) {
        r.addEventListener('change', function () {
            document.querySelectorAll('.seg label').forEach(function (l) { l.classList.toggle('on', l.contains(r) && r.checked); });
        });
    });
</script>
@endsection
