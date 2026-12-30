{{-- View Layer: ProfilePage – the parent's account details and children --}}
@extends('layouts.app')
@section('title', __('View Profile'))

@section('content')
@php($fullName = trim($user->PFName . ' ' . $user->PLName) ?: $user->email)
<div class="profile-hero">
    <div class="avatar big">{{ collect(explode(' ', $fullName))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</div>
    <div class="who">
        <h1>{{ $fullName }}</h1>
        <p><span class="chip">{{ __('Parent ID') }}: {{ $user->parentCode }}</span> <span class="muted">{{ $user->email }}</span></p>
        <p class="muted small">{{ __('Parent') }} &middot; {{ __('Member since :date', ['date' => $user->accRegistrationDetails?->format('d M Y') ?? '–']) }}</p>
    </div>
    <a class="btn" href="{{ route('profile.edit') }}">{{ __('Edit profile') }}</a>
</div>

<div class="card">
    <h2>{{ __('Account details') }}</h2>
    <table>
        <tr><th style="width:35%">{{ __('Parent ID') }}</th><td>{{ $user->parentCode }}</td></tr>
        <tr><th>{{ __('First name') }}</th><td>{{ $user->PFName }}</td></tr>
        <tr><th>{{ __('Last name') }}</th><td>{{ $user->PLName }}</td></tr>
        <tr><th>{{ __('Email') }}</th><td>{{ $user->email }}</td></tr>
        <tr><th>{{ __('Phone number') }}</th><td>{{ $user->phoneNo ?: __('Not provided yet') }}</td></tr>
        <tr><th>{{ __('Street') }}</th><td>{{ $user->street ?: __('Not provided yet') }}</td></tr>
        <tr><th>{{ __('City') }}</th><td>{{ $user->city ?: __('Not provided yet') }}</td></tr>
        <tr><th>{{ __('Postcode') }}</th><td>{{ $user->postcode ?: __('Not provided yet') }}</td></tr>
        <tr><th>{{ __('State') }}</th><td>{{ $user->state ?: __('Not provided yet') }}</td></tr>
    </table>
</div>

<h2 style="margin:26px 0 10px">{{ __('My children') }}</h2>
<div class="card">
    @if ($children->isEmpty())
        <p class="sub" style="margin:0">{{ __('No child profiles yet.') }}</p>
    @else
        <table>
            <thead><tr><th>{{ __('Name') }}</th><th>{{ __('IC / MyKid No.') }}</th><th>{{ __('Date of birth') }}</th><th>{{ __('Relationship') }}</th></tr></thead>
            <tbody>
            @foreach ($children as $child)
                <tr>
                    <td><a href="{{ route('children.show', $child->childID) }}"><b>{{ $child->Cname }}</b></a></td>
                    <td>{{ $child->childIC }}</td>
                    <td>{{ $child->DOB->format('d M Y') }}</td>
                    <td>{{ __((string) $child->relationship) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection