{{-- Parent: notification preferences --}}
@extends('layouts.app')
@section('title', __('Notification preferences'))
@section('main_class', 'wide')

@section('content')
<a href="{{ route('notifications.index') }}">&larr; {{ __('Back to notifications') }}</a>
<h1 style="margin-top:10px">{{ __('Notification preferences') }}</h1>
<p class="sub">{{ __('Choose how AESSS keeps you informed. Notifications always appear here in AESSS; these settings decide which ones are also emailed to you.') }}</p>

<form method="POST" action="{{ route('notifications.preferences.update') }}" class="card">
    @csrf @method('PUT')
    <h2>{{ __('Email') }}</h2>
    @if ($verified)
        <p class="muted small" style="margin-bottom:10px">{{ __('Emails go to :email.', ['email' => $email]) }} <span class="pill ok">{{ __('Verified') }}</span></p>
    @else
        <div class="alert w">{{ __('Your email address is not verified yet, so no emails can be sent.') }}
            <button form="resend" class="linkbtn" type="submit">{{ __('Send verification link') }}</button></div>
    @endif

    <label class="switch"><input type="checkbox" name="email" value="1" @checked($prefs['email']) data-master> <span>{{ __('Send me notifications by email') }}</span></label>

    <div data-email-options style="margin-left:4px">
        <label style="margin-top:16px">{{ __('Which notifications?') }}</label>
        <label class="radio"><input type="radio" name="emailWhich" value="all" @checked(! $prefs['emailUrgentOnly'])> {{ __('All notifications in the categories below') }}</label>
        <label class="radio"><input type="radio" name="emailWhich" value="urgent" @checked($prefs['emailUrgentOnly'])> {{ __('Only urgent notifications (for example a high-risk result)') }}</label>

        <label style="margin-top:16px">{{ __('Categories') }}</label>
        @php($catHelp = ['SCREENING' => __('Sent after a screening and as follow-up reminders for medium or high risk results.'), 'FOLLOW_UP' => __('The NGO checks in on your child, and tells you about an assigned therapist.'), 'ANNOUNCEMENT' => __('General messages from the NGO.'), 'CHILD_ALERT' => __('When your child taps an urgent card (such as Help) on the communication board.')])
        @foreach ($categories as $key => $label)
            <label class="check"><input type="checkbox" name="categories[]" value="{{ $key }}" @checked($prefs['categories'][$key] ?? true)>
                <span><b>{{ __($label) }}</b><small>{{ $catHelp[$key] ?? '' }}</small></span></label>
        @endforeach
    </div>

    <h2 style="margin-top:24px">{{ __('In AESSS') }}</h2>
    <label class="switch"><input type="checkbox" name="showInfo" value="1" @checked($prefs['showInfo'])> <span>{{ __('Show low-priority notifications in the "All" list after I have read them') }}</span></label>
    <p class="hint">{{ __('Urgent and important notifications are always shown.') }}</p>

    <button class="btn" type="submit" style="margin-top:20px">{{ __('Save preferences') }}</button>
</form>
<form id="resend" method="POST" action="{{ route('verification.send') }}">@csrf</form>
<script>
(function () {
    const master = document.querySelector('[data-master]');
    const box = document.querySelector('[data-email-options]');
    function sync() { box.style.opacity = master.checked ? 1 : .45; box.style.pointerEvents = master.checked ? '' : 'none'; }
    master.addEventListener('change', sync); sync();
})();
</script>
@endsection
