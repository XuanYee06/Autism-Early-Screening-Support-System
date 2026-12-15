
{{-- View Layer: NGO Custom Notification Form (P004, UC09) --}}
@extends('layouts.app')

@section('title', 'Send Notification')
@section('main_class', 'narrow wide')

@section('content')

<h1 style="text-align:center">Send Notification</h1>

<p class="sub" style="text-align:center">
    Send recommended next steps to a specific parent.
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

        <label for="parentID"><b>Select Parent</b></label>

        <select name="parentID" id="parentID" required>
            <option value="">-- Select a parent --</option>

            @foreach ($parents as $parent)
                <option value="{{ $parent->userID }}"
                    {{ old('parentID', $selectedParentID ?? '') == $parent->userID ? 'selected' : '' }}>
                    {{ $parent->Pname }} ({{ $parent->email }})
                </option>
            @endforeach

        </select>

        @error('parentID')
            <p class="hint" style="color:red">{{ $message }}</p>
        @enderror

        <br><br>

        <label for="message"><b>Notification Message</b></label>

        <textarea
            name="message"
            id="message"
            rows="5"
            maxlength="255"
            required
            placeholder="Enter recommended next steps for the parent..."
        >{{ old('message') }}</textarea>

        <p class="hint">Maximum 255 characters.</p>

        <div style="display:flex;gap:10px;margin-top:20px">
            <button type="submit" class="btn">
                Send Notification
            </button>
        </div>

    </form>

</div>

@endsection
