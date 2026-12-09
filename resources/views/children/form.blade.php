{{-- View Layer: ChildProfileForm – add (US002 main flow) and edit (US002 A1) --}}
@extends('layouts.app')
@php($editing = $child !== null)
@section('title', $editing ? 'Edit child profile' : 'Add child profile')

@section('content')
<p><a href="{{ route('children.index') }}">&larr; My Children</a></p>
<h1>{{ $editing ? 'Edit child profile' : 'Add child profile' }}</h1>
<p class="sub">Fields marked <span class="req">*</span> are required. Details follow BPPOKU Bahagian A.</p>

@if ($errors->has('ic') && str_contains($errors->first('ic'), 'already exists'))
    <div class="alert e" role="alert">{{ $errors->first('ic') }}</div>
@endif

<div class="card">
    <form method="POST" action="{{ $editing ? route('children.update', $child->childID) : route('children.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <label for="childName">Full name (as in birth certificate) <span class="req">*</span></label>
        <input id="childName" name="childName" value="{{ old('childName', $child->childName ?? '') }}" required
               class="{{ $errors->has('childName') ? 'invalid' : '' }}">
        @error('childName')<div class="err">{{ $message }}</div>@enderror

        <div class="grid2">
            <div>
                <label for="ic">IC / MyKid number <span class="req">*</span></label>
                @if ($editing)
                    <input id="ic" value="{{ $child->ic }}" readonly>
                    <div class="hint">IC number cannot be changed.</div>
                @else
                    <input id="ic" name="ic" value="{{ old('ic') }}" placeholder="YYMMDD-PB-###G" required
                           class="{{ $errors->has('ic') ? 'invalid' : '' }}">
                    @error('ic')<div class="err">{{ $message }}</div>@enderror
                @endif
            </div>
            <div>
                <label for="dateOfBirth">Date of birth <span class="req">*</span></label>
                @if ($editing)
                    <input id="dateOfBirth" value="{{ $child->dateOfBirth->format('d/m/Y') }}" readonly>
                @else
                    <input id="dateOfBirth" name="dateOfBirth" type="date" value="{{ old('dateOfBirth') }}" max="{{ now()->toDateString() }}" required
                           class="{{ $errors->has('dateOfBirth') ? 'invalid' : '' }}">
                    @if ($errors->has('dateOfBirth'))<div class="err">{{ $errors->first('dateOfBirth') }}</div>@else<div class="hint">Must match the first 6 digits of the IC (YYMMDD).</div>@endif
                @endif
            </div>
        </div>

        <label>Gender <span class="req">*</span></label>
        @if ($editing)
            <input value="{{ $child->gender }}" readonly>
        @else
            @foreach (['Male', 'Female'] as $g)
                <label style="display:inline-flex;align-items:center;gap:6px;font-weight:normal;margin:0 18px 0 0">
                    <input type="radio" name="gender" value="{{ $g }}" style="width:auto;min-height:0" @checked(old('gender') === $g)> {{ $g }}
                </label>
            @endforeach
            @error('gender')<div class="err">{{ $message }}</div>@enderror
        @endif

        <label for="address">Home address <span class="req">*</span></label>
        <textarea id="address" name="address" rows="2" required class="{{ $errors->has('address') ? 'invalid' : '' }}">{{ old('address', $child->address ?? '') }}</textarea>
        @error('address')<div class="err">{{ $message }}</div>@enderror

        <label for="relationship">Your relationship to the child <span class="req">*</span></label>
        <select id="relationship" name="relationship" required class="{{ $errors->has('relationship') ? 'invalid' : '' }}">
            <option value="">Select…</option>
            @foreach ($relationships as $r)
                <option value="{{ $r }}" @selected(old('relationship', $child->relationship ?? '') === $r)>{{ $r }}</option>
            @endforeach
        </select>
        @error('relationship')<div class="err">{{ $message }}</div>@enderror

        <div style="display:flex;gap:12px;margin-top:22px">
            <a class="btn sec" href="{{ route('children.index') }}">Cancel</a>
            <button class="btn" type="submit">{{ $editing ? 'Save changes' : 'Save profile' }}</button>
        </div>
    </form>
</div>
@endsection
