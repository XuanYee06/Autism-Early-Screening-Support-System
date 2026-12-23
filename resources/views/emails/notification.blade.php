@extends('emails.layout')
@section('body')
    @php($colors = ['URGENT' => '#B8322A', 'IMPORTANT' => '#B7791F', 'INFO' => '#1E4E9C'])
    @php($u = $n->urgencyLevel())
    <p style="margin:0 0 6px"><span style="display:inline-block;padding:3px 10px;border-radius:12px;background:{{ $colors[$u] }};color:#fff;font-size:12px;font-weight:bold">{{ __(\App\Models\Notification::URGENCIES[$u]) }}</span>
        <span style="color:#6B7785;font-size:12px">&nbsp;{{ __(\App\Models\Notification::CATEGORIES[$n->category()]) }}</span></p>
    <h2 style="margin:8px 0 12px;font-size:19px">{{ $n->title() }}</h2>
    <p style="font-size:15px;line-height:1.6;margin:0 0 16px">{{ $n->getMessage() }}</p>
    @if ($n->therapist)
        <table cellpadding="0" cellspacing="0" width="100%" style="background:#EEF4FF;border-radius:8px;margin:0 0 16px"><tr><td style="padding:12px 14px;font-size:14px;line-height:1.5">
            <b>{{ __('Therapist') }}:</b> {{ $n->therapist->fullName }} &middot; {{ $n->therapist->specialisation }}<br>
            @if ($n->therapist->phoneNo){{ __('Tel.') }} {{ $n->therapist->phoneNo }}@endif
            @if ($n->therapist->email) &middot; {{ $n->therapist->email }}@endif
            @if ($n->therapist->centre)<br>{{ $n->therapist->centre }}@endif
        </td></tr></table>
    @endif
    <p style="margin:0"><a href="{{ route('notifications.index') }}" style="display:inline-block;background:#1E4E9C;color:#fff;text-decoration:none;padding:10px 18px;border-radius:6px;font-weight:bold">{{ __('Open AESSS') }}</a></p>
    <p style="color:#6B7785;font-size:12px;margin:16px 0 0">{{ $n->createdDate?->format('d M Y, h:i A') }}</p>
@endsection
@section('footer')
    {{ __('You get this email because you have a verified AESSS parent account. You can change which emails you get under Notifications > Preferences.') }}
@endsection
