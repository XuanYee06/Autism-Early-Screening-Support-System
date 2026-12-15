
{{-- View Layer: NGO Dashboard (P004, Figure 6.2.4.3) --}}
@extends('layouts.app')
@section('title', 'NGO Dashboard')

@section('content')
<h1 style="text-align:center">NGO Dashboard</h1>

<p class="sub" style="text-align:center">
    Welcome, <b>{{ $authUser->Sname }}</b>
    &middot; Staff No: <b>{{ $authUser->staffNo }}</b>
</p>

<p class="sub" style="text-align:center">
    Choose what you would like to view.
</p>

<div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap">

    {{-- Analytics Card --}}
    <div class="card" style="text-align:center;width:260px">
        <div class="icon-circle" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2.4"
                 stroke-linecap="round">
                <path d="M6 20V11M12 20V5M18 20v-6"/>
            </svg>
        </div>

        <h2 style="margin:10px 0 2px">Analytics</h2>
        <p class="sub" style="font-size:13px">
            View screening statistics
        </p>

        <a class="btn block" style="margin-top:0"
           href="{{ route('ngo.statistics') }}">
            View statistics
        </a>
    </div>

    {{-- M-CHAT-R Questions Card --}}
    <div class="card" style="text-align:center;width:260px">
        <div class="icon-circle" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2.2"
                 stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 6h11M9 12h11M9 18h11"/>
                <path d="M4 6h.01M4 12h.01M4 18h.01"/>
            </svg>
        </div>

        <h2 style="margin:10px 0 2px">M-CHAT-R Questions</h2>
        <p class="sub" style="font-size:13px">
            Edit the screening questions
        </p>

        <a class="btn block" style="margin-top:0"
           href="{{ route('ngo.questions.index') }}">
            Manage questions
        </a>
    </div>

    {{-- Notifications Card --}}
    <div class="card" style="text-align:center;width:260px">
        <div class="icon-circle" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2.2"
                 stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                <path d="M10 21h4"/>
            </svg>
        </div>

        <h2 style="margin:10px 0 2px">Notifications</h2>
        <p class="sub" style="font-size:13px">
            Send recommended next steps to parents
        </p>

        <a class="btn block" style="margin-top:0"
           href="{{ route('ngo.notifications.create') }}">
            Send notification
        </a>
    </div>

</div>
@endsection
