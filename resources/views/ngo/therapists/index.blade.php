{{-- NGO Admin Portal: therapists and their caseloads --}}
@extends('layouts.app')
@section('title', __('Therapists'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Therapists') }}</h1>
        <p class="sub">{{ __('The NGO\'s therapists and the children each one tracks.') }}</p>
    </div>
    <a class="btn" href="{{ route('ngo.therapists.create') }}">+ {{ __('Add therapist') }}</a>
</div>

@if ($therapists->isEmpty())
    <div class="card empty"><b>{{ __('No therapists yet.') }}</b><p class="small">{{ __('Add your therapists, then assign children to them from the child records.') }}</p></div>
@else
    <div class="kpis" style="grid-template-columns:repeat(auto-fill,minmax(280px,1fr))">
        @foreach ($therapists as $t)
            @php($pct = $t->maxCaseload > 0 ? min(100, round($t->activeCases * 100 / $t->maxCaseload)) : 0)
            <a class="kpi" href="{{ route('ngo.therapists.show', $t->therapistID) }}" style="text-decoration:none;color:inherit;{{ $t->isActive ? '' : 'opacity:.6' }}">
                <i><svg viewBox="0 0 24 24"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8z"/></svg></i>
                <b style="font-size:17px;padding-right:40px">{{ $t->fullName }}</b>
                <span>{{ $t->specialisation }}@unless ($t->isActive) &middot; <b style="display:inline;font-size:12px;color:#9B2117">{{ __('Inactive') }}</b>@endunless</span>
                <div class="row small" style="margin-top:12px"><span>{{ __('Children tracked') }}</span><b style="display:inline;font-size:13px">{{ $t->activeCases }} / {{ $t->maxCaseload }}</b></div>
                <div class="meter" style="margin-top:6px"><span class="{{ $t->activeCases >= $t->maxCaseload ? 'full' : '' }}" style="width:{{ $pct }}%"></span></div>
                @if ($t->centre)<div class="hint">{{ $t->centre }}</div>@endif
            </a>
        @endforeach
    </div>
@endif
@endsection
