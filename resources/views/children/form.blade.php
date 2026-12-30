{{-- View Layer: ChildProfileForm – add (US002 main flow) and edit (US002 A1) --}}
@extends('layouts.app')
@php($editing = $child !== null)
@section('title', $editing ? __('Edit child profile') : __('Add child profile'))

@section('content')
<p><a href="{{ route('children.index') }}">&larr; {{ __('My Children') }}</a></p>
<h1>{{ $editing ? __('Edit child profile') : __('Add child profile') }}</h1>
<p class="sub">{{ __('Fields marked') }} <span class="req">*</span> {{ __('are required.') }}</p>

@if ($errors->has('childIC') && str_contains($errors->first('childIC'), 'already exists'))
    <div class="alert e" role="alert">{{ $errors->first('childIC') }}</div>
@endif

@include('children.partials.bppoku-styles')
<form method="POST" action="{{ $editing ? route('children.update', $child->childID) : route('children.store') }}" novalidate>
<div class="card">
        @csrf
        @if ($editing) @method('PUT') @endif
        <h2 class="bp-h">{{ __('Personal details') }}</h2>

        <div class="grid2">
            <div>
                <label for="CFName">{{ __('First name') }} <span class="req">*</span></label>
                <input id="CFName" name="CFName" value="{{ old('CFName', $child->CFName ?? '') }}" required
                    class="{{ $errors->has('CFName') ? 'invalid' : '' }}">
                @error('CFName')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="CLName">{{ __('Last name') }} <span class="req">*</span></label>
                <input id="CLName" name="CLName" value="{{ old('CLName', $child->CLName ?? '') }}" required
                    class="{{ $errors->has('CLName') ? 'invalid' : '' }}">
                @error('CLName')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="grid2">
            <div>
                <label for="childIC">{{ __('IC / MyKid number') }} <span class="req">*</span></label>
                @if ($editing)
                    <input id="childIC" value="{{ $child->childIC }}" readonly>
                    <div class="hint">{{ __('IC number cannot be changed.') }}</div>
                @else
                    <input id="childIC" name="childIC" value="{{ old('childIC') }}" placeholder="YYMMDD-PB-###G" required
                           class="{{ $errors->has('childIC') ? 'invalid' : '' }}">
                    @error('childIC')<div class="err">{{ $message }}</div>@enderror
                @endif
            </div>
            <div>
                <label for="DOB">{{ __('Date of birth') }} <span class="req">*</span></label>
                @if ($editing)
                    <input id="DOB" value="{{ $child->DOB->format('d/m/Y') }}" readonly>
                @else
                    <input id="DOB" name="DOB" type="date" value="{{ old('DOB') }}" max="{{ now()->toDateString() }}" required
                           class="{{ $errors->has('DOB') ? 'invalid' : '' }}">
                    @if ($errors->has('DOB'))<div class="err">{{ $errors->first('DOB') }}</div>@else<div class="hint">{{ __('Must match the first 6 digits of the IC (YYMMDD).') }}</div>@endif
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
                                out.textContent = m + ' ' + @json(__('months')) + ' – ' + (ok ? @json(__('eligible for M-CHAT-R screening'))
                                    : (m < MIN ? @json(__('not eligible yet'))
                                               : @json(__('not eligible'))));
                            }
                            dob.addEventListener('input', check);
                            check();
                        })();
                    </script>
                @endif
            </div>
        </div>

        <label>{{ __('Gender') }} <span class="req">*</span></label>
        @if ($editing)
            <input value="{{ __((string) $child->gender) }}" readonly>
        @else
            @foreach (['Male', 'Female'] as $g)
                <label style="display:inline-flex;align-items:center;gap:6px;font-weight:normal;margin:0 18px 0 0">
                    <input type="radio" name="gender" value="{{ $g }}" style="width:auto;min-height:0" @checked(old('gender') === $g)> {{ $g }}
                </label>
            @endforeach
            @error('gender')<div class="err">{{ $message }}</div>@enderror
        @endif

        <h2 class="bp-h">{{ __('Home address') }}</h2>
        @include('children.partials.input', ['name' => 'street', 'label' => __('Street'), 'value' => $child->street ?? '', 'required' => true, 'maxlength' => 150])
        <div class="grid3">
            @include('children.partials.input', ['name' => 'city', 'label' => __('City'), 'value' => $child->city ?? '', 'required' => true, 'maxlength' => 80])
            @include('children.partials.input', ['name' => 'postcode', 'label' => __('Postcode'), 'value' => $child->postcode ?? '', 'required' => true, 'maxlength' => 5, 'inputmode' => 'numeric'])
            @include('children.partials.select', ['name' => 'state', 'label' => __('State'), 'options' => $options['states'], 'value' => $child->state ?? '', 'required' => true, 'placeholder' => __('Select…')])
        </div>

        <label for="relationship">{{ __('Your relationship to the child') }} <span class="req">*</span></label>
        <select id="relationship" name="relationship" required class="{{ $errors->has('relationship') ? 'invalid' : '' }}">
            <option value="">{{ __('Select…') }}</option>
            @foreach ($relationships as $r)
                <option value="{{ $r }}" @selected(old('relationship', $child->relationship ?? '') === $r)>{{ $r }}</option>
            @endforeach
        </select>
        @error('relationship')<div class="err">{{ $message }}</div>@enderror

        {{-- Other personal details --}}
        @include('children.partials.bppoku-form')

        <div style="display:flex;gap:12px;margin-top:22px">
            <a class="btn sec" href="{{ route('children.index') }}">{{ __('Cancel') }}</a>
            <button class="btn" type="submit">{{ $editing ? __('Save changes') : __('Save profile') }}</button>
        </div>
</form>
@endsection
