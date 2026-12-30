
{{-- View Layer: NGO Dashboard (P004, Figure 6.2.4.3) --}}
@extends('layouts.app')
@section('title', __('NGO Dashboard'))

@section('content')
<h1>{{ __('NGO Dashboard') }}</h1>

<p class="sub">
    {{ __('Welcome,') }} <b>{{ $authUser->Sname }}</b>
    &middot; {{ __('Staff No:') }} <b>{{ $authUser->staffNo }}</b>
</p>

<p class="sub">
    {{ __('Choose what you would like to view.') }}
</p>

@php($alerts = \App\Models\StaffNotification::with('child')->where('userID', $authUser->userID)->where('isRead', false)->orderByDesc('createdDate')->limit(3)->get())
@if ($alerts->isNotEmpty())
    <div class="card" style="border-left:4px solid #B8322A;margin-bottom:14px">
        <div class="row"><h2 style="margin:0">{{ __('New alerts') }} <span class="count">{{ $staffUnread ?? $alerts->count() }}</span></h2><a class="small" href="{{ route('ngo.inbox.index') }}">{{ __('Open inbox') }} &rarr;</a></div>
        @foreach ($alerts as $al)
            <div class="row" style="padding:8px 0;border-bottom:1px solid #EEF1F4">
                <span><span class="badge urg {{ strtolower($al->urgency) }}">{{ $al->urgency === 'URGENT' ? __('High risk') : __('Medium risk') }}</span>
                    <b>{{ $al->child?->Cname ?? $al->title }}</b> <span class="muted small">&middot; {{ $al->createdDate->diffForHumans() }}</span></span>
                @if ($al->childID)
                    <form method="POST" action="{{ route('ngo.inbox.open', $al->staffNotificationID) }}">@csrf<button class="btn sm sec" type="submit">{{ __('Open record') }}</button></form>
                @endif
            </div>
        @endforeach
    </div>
@endif

@if (! empty($overview))
@php($labelsR = ['LOW' => __('Low'), 'MEDIUM' => __('Medium'), 'HIGH' => __('High')])
<div class="kpis">
    <a class="kpi" href="{{ route('ngo.children.index') }}" style="text-decoration:none;color:inherit"><i><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/></svg></i><b>{{ $overview['registeredChildren'] }}</b><span>{{ __('Children registered') }}</span></a>
    <a class="kpi" href="{{ route('ngo.statistics') }}" style="text-decoration:none;color:inherit"><i><svg viewBox="0 0 24 24"><path d="M9 11l3 3 8-8"/></svg></i><b>{{ $overview['totalScreenings'] }}</b><span>{{ __('Screenings done') }} &middot; {{ $overview['thisWeek'] }} {{ __('this week') }}</span></a>
    <a class="kpi red" href="{{ route('ngo.children.index', ['risk' => 'HIGH', 'sort' => 'risk']) }}" style="text-decoration:none;color:inherit"><i><svg viewBox="0 0 24 24"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg></i><b>{{ $overview['latestByRisk']['HIGH'] }}</b><span>{{ __('Children at high risk') }}</span></a>
    <a class="kpi amber" href="{{ route('ngo.children.index', ['risk' => 'AT_RISK', 'therapist' => 'none', 'sort' => 'risk']) }}" style="text-decoration:none;color:inherit"><i><svg viewBox="0 0 24 24"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8z"/></svg></i><b>{{ $overview['atRiskWithoutTherapist'] }}</b><span>{{ __('At risk without a therapist') }}</span></a>
</div>

<div class="grid-3">
    <div class="card" style="margin:0">
        <div class="row"><h2 style="margin:0">{{ __('Screenings in the last 8 weeks') }}</h2><a class="small" href="{{ route('ngo.statistics', ['group' => 'week']) }}">{{ __('Summary by week') }} &rarr;</a></div>
        @include('ngo.partials.bar-chart', ['series' => $trend])
    </div>
    <div class="card" style="margin:0">
        <div class="row"><h2 style="margin:0">{{ __('Recent screenings') }}</h2><a class="small" href="{{ route('ngo.children.index', ['sort' => 'recent']) }}">{{ __('All') }} &rarr;</a></div>
        @forelse ($recent as $r)
            <a href="{{ route('ngo.children.show', $r->childID) }}" class="row" style="text-decoration:none;color:inherit;padding:9px 0;border-bottom:1px solid #EEF1F4">
                <span><b class="small">{{ $r->child?->Cname }}</b><span class="hint" style="display:block;margin:0">{{ $r->reportDate->format('d M Y') }} &middot; {{ __('score') }} {{ $r->test?->totalScore }}</span></span>
                <span class="badge risk-{{ strtolower($r->riskLevel) }}">{{ $labelsR[$r->riskLevel] }}</span>
            </a>
        @empty
            <p class="muted small" style="margin-top:10px">{{ __('No screenings yet.') }}</p>
        @endforelse
    </div>
</div>

<div class="card">
    <div class="row">
        <h2 style="margin:0">{{ __('Quick actions') }}</h2>
    </div>
    <div class="actions" style="margin-top:12px">
        <a class="btn" href="{{ route('ngo.children.index') }}">{{ __('Search children') }}</a>
        <a class="btn ghost" href="{{ route('ngo.therapists.index') }}">{{ __('Therapists') }} ({{ $overview['activeTherapists'] }})</a>
        <a class="btn sec" href="{{ route('ngo.export') }}">{{ __('Export to Excel') }}</a>
        <div class="dropdown">
            <a class="btn sec" href="#" data-dropdown>{{ __('Download report') }} &#9662;</a>
            <div class="dropdown-menu">
                @foreach (\App\Http\Controllers\NgoReportController::PERIODS as $k => $v)
                    <a href="{{ route('ngo.report', ['period' => $k]) }}">{{ __($v) }}<small>{{ __('PDF') }}</small></a>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif

<div style="display:flex;gap:16px;flex-wrap:wrap;margin-top:6px">

    {{-- Analytics Card --}}
    <div class="card" style="text-align:center;width:260px">
        <div class="icon-circle" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2.4"
                 stroke-linecap="round">
                <path d="M6 20V11M12 20V5M18 20v-6"/>
            </svg>
        </div>

        <h2 style="margin:10px 0 2px">{{ __('Analytics') }}</h2>
        <p class="sub" style="font-size:13px">
            {{ __('View screening statistics') }}
        </p>

        <a class="btn block" style="margin-top:0"
           href="{{ route('ngo.statistics') }}">
            {{ __('View statistics') }}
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

        <h2 style="margin:10px 0 2px">{{ __('M-CHAT-R Questions') }}</h2>
        <p class="sub" style="font-size:13px">
            {{ __('Edit the screening questions') }}
        </p>

        <a class="btn block" style="margin-top:0"
           href="{{ route('ngo.questions.index') }}">
            {{ __('Manage questions') }}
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

        <h2 style="margin:10px 0 2px">{{ __('Notifications') }}</h2>
        <p class="sub" style="font-size:13px">
            {{ __('Send recommended next steps to parents') }}
        </p>

        <a class="btn block" style="margin-top:0"
           href="{{ route('ngo.notifications.create') }}">
            {{ __('Send notification') }}
        </a>
    </div>

</div>
@endsection
