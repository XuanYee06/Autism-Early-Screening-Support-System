
{{-- View Layer: NGO Custom Notification Form (P004, UC09) --}}
@extends('layouts.app')

@section('title', __('Send Notification'))
@section('main_class', 'narrow wide')

@section('content')

<h1 style="text-align:center">{{ __('Send Notification') }}</h1>

<p class="sub" style="text-align:center">
    {{ __('Send recommended next steps to a specific parent.') }}
</p>

@if (session('success'))
    <div class="alert" role="alert">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert e" role="alert">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<div class="card">

    <form method="POST" action="{{ route('ngo.notifications.store') }}">
        @csrf

        <label for="parentID"><b>{{ __('Select Parent') }}</b></label>

        <select name="parentID" id="parentID" required>
            <option value="">-- {{ __('Select a parent') }} --</option>

            @foreach ($parents as $parent)
                <option value="{{ $parent->userID }}"
                    {{ old('parentID', $selectedParentID ?? '') == $parent->userID ? 'selected' : '' }}>
                    {{ $parent->Pname }} ({{ $parent->parentCode }} &middot; {{ $parent->email }})
                </option>
            @endforeach

        </select>

        @error('parentID')
            <p class="hint" style="color:red">{{ $message }}</p>
        @enderror

        <div class="grid2" style="margin-top:6px">
            <div>
                <label for="childID"><b>{{ __('About which child?') }}</b> <span class="muted small">({{ __('optional') }})</span></label>
                <select name="childID" id="childID">
                    <option value="">{{ __('-- Not about a specific child --') }}</option>
                    @foreach ($parents as $parent)
                        @foreach ($parent->children as $c)
                            <option value="{{ $c->childID }}" data-parent="{{ $parent->userID }}"
                                {{ (string) old('childID', $selectedChildID ?? '') === (string) $c->childID ? 'selected' : '' }}>{{ $c->Cname }}</option>
                        @endforeach
                    @endforeach
                </select>
                @error('childID')<p class="hint" style="color:red">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="urgency"><b>{{ __('Urgency') }}</b></label>
                <select name="urgency" id="urgency">
                    @foreach (($urgencies ?? []) as $k => $v)
                        <option value="{{ $k }}" @selected(old('urgency', 'INFO') === $k)>{{ __($v) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <p class="hint">{{ __('The child\'s name is shown on the notification. Urgent notifications are shown first and emailed to parents who only want urgent emails.') }}</p>

        <br>

        <label for="message"><b>{{ __('Notification Message') }}</b></label>

        <textarea
            name="message"
            id="message"
            rows="5"
            maxlength="255"
            required
            placeholder="{{ __('Enter recommended next steps for the parent...') }}"
        >{{ old('message') }}</textarea>

        <p class="hint">{{ __('Maximum 255 characters.') }}</p>

        <div style="display:flex;gap:10px;margin-top:20px">
            <button type="submit" class="btn">
                {{ __('Send Notification') }}
            </button>
        </div>

    </form>

</div>
<script>
(function () {
    // Only list the selected parent's children.
    const parent = document.getElementById('parentID');
    const child = document.getElementById('childID');
    function sync() {
        child.querySelectorAll('option[data-parent]').forEach(function (o) {
            const show = o.dataset.parent === parent.value;
            o.hidden = !show; o.disabled = !show;
            if (!show && o.selected) child.value = '';
        });
    }
    parent.addEventListener('change', sync); sync();
})();
</script>

@endsection
