{{-- NGO Admin Portal: add / edit therapist --}}
@extends('layouts.app')
@php($editing = $therapist !== null)
@section('title', $editing ? __('Edit therapist') : __('Add therapist'))
@section('main_class', 'wide')

@section('content')
<p><a href="{{ $editing ? route('ngo.therapists.show', $therapist->therapistID) : route('ngo.therapists.index') }}">&larr; {{ __('Therapists') }}</a></p>
<h1>{{ $editing ? __('Edit therapist') : __('Add therapist') }}</h1>
<p class="sub">{{ __('Therapists work under the NGO and do not need an account. NGO staff assign children to them.') }}</p>

<form class="card" method="POST" action="{{ $editing ? route('ngo.therapists.update', $therapist->therapistID) : route('ngo.therapists.store') }}" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif
    <label for="fullName">{{ __('Full name') }} <span class="req">*</span></label>
    <input id="fullName" name="fullName" value="{{ old('fullName', $therapist->fullName ?? '') }}" maxlength="100" class="{{ $errors->has('fullName') ? 'invalid' : '' }}">
    @error('fullName')<div class="err">{{ $message }}</div>@enderror

    <label for="specialisation">{{ __('Specialisation') }} <span class="req">*</span></label>
    <select id="specialisation" name="specialisation" class="{{ $errors->has('specialisation') ? 'invalid' : '' }}">
        <option value="">{{ __('Choose…') }}</option>
        @foreach ($specialisations as $s)<option value="{{ $s }}" @selected(old('specialisation', $therapist->specialisation ?? '') === $s)>{{ __($s) }}</option>@endforeach
    </select>
    @error('specialisation')<div class="err">{{ $message }}</div>@enderror

    <div class="grid2">
        <div>
            <label for="email">{{ __('Email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $therapist->email ?? '') }}" class="{{ $errors->has('email') ? 'invalid' : '' }}">
            @error('email')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label for="phoneNo">{{ __('Phone number') }}</label>
            <input id="phoneNo" name="phoneNo" value="{{ old('phoneNo', $therapist->phoneNo ?? '') }}" placeholder="012-3456789" class="{{ $errors->has('phoneNo') ? 'invalid' : '' }}">
            @error('phoneNo')<div class="err">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="grid2">
        <div>
            <label for="centre">{{ __('Centre / location') }}</label>
            <input id="centre" name="centre" value="{{ old('centre', $therapist->centre ?? '') }}" maxlength="150" placeholder="{{ __('e.g. Pusat Terapi Skudai') }}">
        </div>
        <div>
            <label for="maxCaseload">{{ __('Maximum children') }} <span class="req">*</span></label>
            <input id="maxCaseload" name="maxCaseload" type="number" min="1" max="100" value="{{ old('maxCaseload', $therapist->maxCaseload ?? 10) }}" class="{{ $errors->has('maxCaseload') ? 'invalid' : '' }}">
            @error('maxCaseload')<div class="err">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="actions" style="margin-top:20px">
        <a class="btn sec" href="{{ $editing ? route('ngo.therapists.show', $therapist->therapistID) : route('ngo.therapists.index') }}">{{ __('Cancel') }}</a>
        <button class="btn" type="submit">{{ $editing ? __('Save changes') : __('Add therapist') }}</button>
    </div>
</form>
@endsection
