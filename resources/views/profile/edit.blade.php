{{-- View Layer: ProfileForm – edit the parent's account details --}}
@extends('layouts.app')
@section('title', __('Edit profile'))

@section('content')
<p><a href="{{ route('profile.show') }}">&larr; {{ __('View Profile') }}</a></p>
<h1>{{ __('Edit profile') }}</h1>
<p class="sub">{{ __('Fields marked') }} <span class="req">*</span> {{ __('are required.') }} </p>

<div class="card">
    <form method="POST" action="{{ route('profile.update') }}" novalidate>
        @csrf
        @method('PUT')

        <label for="parentNo">{{ __('Parent ID') }}</label>
        <input id="parentNo" value="{{ $user->parentCode }}" readonly>

        <div class="grid2">
            <div>
                <label for="PFName">{{ __('First name') }} <span class="req">*</span></label>
                <input id="PFName" name="PFName" value="{{ old('PFName', $user->PFName) }}" required
                       class="{{ $errors->has('PFName') ? 'invalid' : '' }}">
                @error('PFName')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="PLName">{{ __('Last name') }} <span class="req">*</span></label>
                <input id="PLName" name="PLName" value="{{ old('PLName', $user->PLName) }}" required
                       class="{{ $errors->has('PLName') ? 'invalid' : '' }}">
                @error('PLName')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>

        <label for="email">{{ __('Email address') }}</label>
        <input id="email" type="email" value="{{ $user->email }}" readonly>
        <div class="hint">{{ __('Your email address cannot be changed.') }}</div>

        <label for="phoneNo">{{ __('Phone number') }} <span class="req">*</span></label>
        <input id="phoneNo" name="phoneNo" type="tel" value="{{ old('phoneNo', $user->phoneNo) }}" placeholder="012-3456789" required
               class="{{ $errors->has('phoneNo') ? 'invalid' : '' }}">
        @error('phoneNo')<div class="err">{{ $message }}</div>@enderror

        <label for="street">{{ __('Street') }} <span class="req">*</span></label>
        <input id="street" name="street" value="{{ old('street', $user->street) }}" required
               class="{{ $errors->has('street') ? 'invalid' : '' }}">
        @error('street')<div class="err">{{ $message }}</div>@enderror

        <div class="grid2">
            <div>
                <label for="city">{{ __('City') }} <span class="req">*</span></label>
                <input id="city" name="city" value="{{ old('city', $user->city) }}" required
                       class="{{ $errors->has('city') ? 'invalid' : '' }}">
                @error('city')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="postcode">{{ __('Postcode') }} <span class="req">*</span></label>
                <input id="postcode" name="postcode" inputmode="numeric" maxlength="5" value="{{ old('postcode', $user->postcode) }}" required
                       class="{{ $errors->has('postcode') ? 'invalid' : '' }}">
                @error('postcode')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>

        @include('children.partials.select', ['name' => 'state', 'label' => __('State'), 'options' => config('bppoku.states'), 'value' => $user->state, 'required' => true, 'placeholder' => __('Select…')])

        <div style="display:flex;gap:12px;margin-top:22px">
            <a class="btn sec" href="{{ route('profile.show') }}">{{ __('Cancel') }}</a>
            <button class="btn" type="submit">{{ __('Save changes') }}</button>
        </div>
    </form>
</div>
@endsection