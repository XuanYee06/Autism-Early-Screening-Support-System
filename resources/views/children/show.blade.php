{{-- View Layer: ChildProfilePage – single profile (UC02) --}}
@extends('layouts.app')
@section('title', $child->childName)

@section('content')
<p><a href="{{ route('children.index') }}">&larr; My Children</a></p>
<div class="card">
    <div class="row">
        <h1>{{ $child->childName }}</h1>
        <a class="btn sec" href="{{ route('children.edit', $child->childID) }}">Edit</a>
    </div>
    <table style="margin-top:12px">
        <tr><th style="width:35%">IC / MyKid number</th><td>{{ $child->ic }}</td></tr>
        <tr><th>Date of birth</th><td>{{ $child->dateOfBirth->format('d M Y') }} ({{ $child->getAgeInMonths() }} months)</td></tr>
        <tr><th>Gender</th><td>{{ $child->gender }}</td></tr>
        <tr><th>Home address</th><td>{{ $child->address }}</td></tr>
        <tr><th>Your relationship</th><td>{{ $child->relationship }}</td></tr>
    </table>
</div>
@endsection
