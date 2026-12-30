{{-- View Layer: StaffProfilePage – the NGO staff member's details (read only) --}}
@extends('layouts.app')
@section('title', __('View Profile'))
@section('main_class', 'wide')

@section('content')
@php($fullName = trim($user->SFName . ' ' . $user->SLName) ?: $user->email)
<div class="profile-hero">
    <div class="avatar big">{{ collect(explode(' ', $fullName))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</div>
    <div class="who">
        <h1>{{ $fullName }}</h1>
        <p><span class="chip">{{ __('Staff No') }}: {{ $user->staffNo ?: '–' }}</span> <span class="muted">{{ $user->email }}</span></p>
        <p class="muted small">{{ __('NGO Staff') }} &middot; {{ __('Member since :date', ['date' => $user->accRegistrationDetails?->format('d M Y') ?? '–']) }}</p>
    </div>
</div>

<div class="card">
    <h2>{{ __('Account details') }}</h2>
    <table>
        <tr><th style="width:35%">{{ __('Staff No') }}</th><td>{{ $user->staffNo }}</td></tr>
        <tr><th>{{ __('First name') }}</th><td>{{ $user->SFName }}</td></tr>
        <tr><th>{{ __('Last name') }}</th><td>{{ $user->SLName }}</td></tr>
        <tr><th>{{ __('Email') }}</th><td>{{ $user->email }}</td></tr>
        @if ($user->phoneNo)<tr><th>{{ __('Phone number') }}</th><td>{{ $user->phoneNo }}</td></tr>@endif
    </table>
    <p class="hint">{{ __('NGO staff details are managed by the NGO.') }}</p>
</div>
@endsection
