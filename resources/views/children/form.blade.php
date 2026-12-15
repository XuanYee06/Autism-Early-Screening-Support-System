{{-- View Layer: ChildProfileForm – add (US002 main flow) and edit (US002 A1) --}}
@extends('layouts.app')
@php($editing = $child !== null)
@section('title', $editing ? 'Edit child profile' : 'Add child profile')

@section('content')
<p><a href="{{ route('children.index') }}">&larr; My Children</a></p>
<h1>{{ $editing ? 'Edit child profile' : 'Add child profile' }}</h1>
<p class="sub">Fields marked <span class="req">*</span> are required. Details follow BPPOKU Bahagian A.</p>

@if ($errors->has('childIC') && str_contains($errors->first('childIC'), 'already exists'))
    <div class="alert e" role="alert">{{ $errors->first('childIC') }}</div>
@endif

@include('children.partials.bppoku-styles')
<form method="POST" action="{{ $editing ? route('children.update', $child->childID) : route('children.store') }}" novalidate>
<div class="card">
        @csrf
        @if ($editing) @method('PUT') @endif
        <h2 class="bp-h">1. Personal details <span>(Maklumat Peribadi)</span></h2>

        <div class="grid2">
            <div>
                <label for="CFName">First name <span class="req">*</span></label>
                <input id="CFName" name="CFName" value="{{ old('CFName', $child->CFName ?? '') }}" required
                    class="{{ $errors->has('CFName') ? 'invalid' : '' }}">
                @error('CFName')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="CLName">Last name <span class="req">*</span></label>
                <input id="CLName" name="CLName" value="{{ old('CLName', $child->CLName ?? '') }}" required
                    class="{{ $errors->has('CLName') ? 'invalid' : '' }}">
                @error('CLName')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="grid2">
            <div>
                <label for="childIC">IC / MyKid number <span class="req">*</span></label>
                @if ($editing)
                    <input id="childIC" value="{{ $child->childIC }}" readonly>
                    <div class="hint">IC number cannot be changed.</div>
                @else
                    <input id="childIC" name="childIC" value="{{ old('childIC') }}" placeholder="YYMMDD-PB-###G" required
                           class="{{ $errors->has('childIC') ? 'invalid' : '' }}">
                    @error('childIC')<div class="err">{{ $message }}</div>@enderror
                @endif
            </div>
            <div>
                <label for="DOB">Date of birth <span class="req">*</span></label>
                @if ($editing)
                    <input id="DOB" value="{{ $child->DOB->format('d/m/Y') }}" readonly>
                @else
                    <input id="DOB" name="DOB" type="date" value="{{ old('DOB') }}" max="{{ now()->toDateString() }}" required
                           class="{{ $errors->has('DOB') ? 'invalid' : '' }}">
                    @if ($errors->has('DOB'))<div class="err">{{ $errors->first('DOB') }}</div>@else<div class="hint">Must match the first 6 digits of the IC (YYMMDD).</div>@endif
                    <div id="eligibilityHint" class="hint" aria-live="polite"></div>
                    <script>
                        // Live check while registering: M-CHAT-R screening is for {{ config('aesss.mchat_min_months') }}–{{ config('aesss.mchat_max_months') }} months.
                        (function () {
                            const MIN = {{ (int) config('aesss.mchat_min_months') }}, MAX = {{ (int) config('aesss.mchat_max_months') }};
                            const dob = document.getElementById('DOB'), out = document.getElementById('eligibilityHint');
                            function check() {
                                if (!dob.value) { out.textContent = ''; return; }
                                const b = new Date(dob.value), t = new Date();
                                let m = (t.getFullYear() - b.getFullYear()) * 12 + (t.getMonth() - b.getMonth());
                                if (t.getDate() < b.getDate()) m--;
                                m = Math.max(0, m);
                                const ok = m >= MIN && m <= MAX;
                                out.style.color = ok ? '#1D6B3F' : '#9B2117';
                                out.textContent = m + ' months – ' + (ok ? 'eligible for M-CHAT-R screening'
                                    : (m < MIN ? 'not eligible yet (screening starts at ' + MIN + ' months)'
                                               : 'not eligible (screening is only up to ' + MAX + ' months)'));
                            }
                            dob.addEventListener('input', check);
                            check();
                        })();
                    </script>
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

        <label for="address">Home address</label>
        <input id="address" value="{{ $address }}" readonly>
        <div class="hint">Copied from your address in <a href="{{ route('profile.show') }}">View Profile</a>. Change it there and it updates here.</div>

        <label for="relationship">Your relationship to the child <span class="req">*</span></label>
        <select id="relationship" name="relationship" required class="{{ $errors->has('relationship') ? 'invalid' : '' }}">
            <option value="">Select…</option>
            @foreach ($relationships as $r)
                <option value="{{ $r }}" @selected(old('relationship', $child->relationship ?? '') === $r)>{{ $r }}</option>
            @endforeach
        </select>
        @error('relationship')<div class="err">{{ $message }}</div>@enderror

        {{-- BPPOKU (Pindaan 2019) Bahagian A: the rest of Maklumat Peribadi, then Pendidikan, Pekerjaan and Waris Terdekat --}}
        @include('children.partials.bppoku-form')

        <div style="display:flex;gap:12px;margin-top:22px">
            <a class="btn sec" href="{{ route('children.index') }}">Cancel</a>
            <button class="btn" type="submit">{{ $editing ? 'Save changes' : 'Save profile' }}</button>
        </div>
</form>
@endsection
