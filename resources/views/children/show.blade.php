{{-- View Layer: ChildProfilePage – single profile (UC02) --}}
@extends('layouts.app')
@section('title', $child->Cname)

@section('content')
<p><a href="{{ route('children.index') }}">&larr; My Children</a></p>
<div class="card">
    <div class="row">
        <h1>{{ $child->Cname }}</h1>
        <a class="btn sec" href="{{ route('children.edit', $child->childID) }}">Edit</a>
    </div>
    <table style="margin-top:12px">
        <tr><th style="width:35%">IC / MyKid number</th><td>{{ $child->childIC }}</td></tr>
        <tr><th>Date of birth</th><td>{{ $child->DOB->format('d M Y') }} ({{ $child->getAgeInMonths() }} months)</td></tr>
        <tr><th>M-CHAT-R screening</th><td>
            <span class="badge {{ $child->isEligibleForScreening() ? 'risk-low' : 'risk-high' }}">{{ $child->isEligibleForScreening() ? 'Eligible' : 'Not eligible' }}</span>
            <span class="hint" style="margin-left:6px">{{ $child->screeningEligibilityText() }}</span>
        </td></tr>
        <tr><th>Gender</th><td>{{ $child->gender }}</td></tr>
        <tr><th>Home address</th><td>{{ $child->address }}</td></tr>
        <tr><th>Your relationship</th><td>{{ $child->relationship }}</td></tr>
    </table>
</div>

{{-- BPPOKU (Pindaan 2019) Bahagian A --}}
@include('children.partials.bppoku-show')
@endsection
