{{-- View Layer: ChildProfilePage – single profile (UC02) --}}
@extends('layouts.app')
@section('title', $child->Cname)

@section('content')
<p><a href="{{ route('children.index') }}">&larr; {{ __('My Children') }}</a></p>
<div class="card">
    <div class="row">
        <h1>{{ $child->Cname }}</h1>
        <a class="btn sec" href="{{ route('children.edit', $child->childID) }}">{{ __('Edit') }}</a>
    </div>
    <table style="margin-top:12px">
        <tr><th style="width:35%">{{ __('IC / MyKid number') }}</th><td>{{ $child->childIC }}</td></tr>
        <tr><th>{{ __('Date of birth') }}</th><td>{{ $child->DOB->format('d M Y') }} ({{ __(':v1 months)', ['v1' => $child->getAgeInMonths()]) }}</td></tr>
        <tr><th>{{ __('M-CHAT-R screening') }}</th><td>
            <span class="badge {{ $child->isEligibleForScreening() ? 'risk-low' : 'risk-high' }}">{{ $child->isEligibleForScreening() ? __('Eligible') : __('Not eligible') }}</span>
            <span class="hint" style="margin-left:6px">{{ $child->screeningEligibilityText() }}</span>
        </td></tr>
        <tr><th>{{ __('Gender') }}</th><td>{{ __((string) $child->gender) }}</td></tr>
        <tr><th>{{ __('Street') }}</th><td>{{ $child->street ?: '–' }}</td></tr>
        <tr><th>{{ __('City') }}</th><td>{{ $child->city ?: '–' }}</td></tr>
        <tr><th>{{ __('Postcode') }}</th><td>{{ $child->postcode ?: '–' }}</td></tr>
        <tr><th>{{ __('State') }}</th><td>{{ $child->state ?: '–' }}</td></tr>
        <tr><th>{{ __('Your relationship') }}</th><td>{{ __((string) $child->relationship) }}</td></tr>
    </table>
</div>

{{-- Other personal details --}}
@include('children.partials.bppoku-show')
@endsection
