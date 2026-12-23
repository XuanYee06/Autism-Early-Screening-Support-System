@extends('emails.layout')
@section('body')
    <h2 style="margin:0 0 12px;font-size:19px">{{ __('Hello :name,', ['name' => $user->Pname ?: $user->email]) }}</h2>
    <p style="font-size:15px;line-height:1.6">{{ __('Thank you for registering with AESSS. Please confirm your email address so we can send you screening reminders and messages from the NGO, even when you are not logged in.') }}</p>
    <p style="margin:20px 0"><a href="{{ $link }}" style="display:inline-block;background:#1E4E9C;color:#fff;text-decoration:none;padding:12px 22px;border-radius:6px;font-weight:bold">{{ __('Verify my email') }}</a></p>
    <p style="font-size:13px;color:#6B7785;line-height:1.5">{{ __('This link expires in :hours hours. If the button does not work, copy this address into your browser:', ['hours' => config('aesss.verify_hours', 48)]) }}<br><span style="word-break:break-all">{{ $link }}</span></p>
@endsection
@section('footer')
    {{ __('If you did not create an AESSS account, you can ignore this email.') }}
@endsection
