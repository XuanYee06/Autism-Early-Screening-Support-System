{{-- View Layer: StaffProfilePage – the NGO staff member's details (read only) --}}
@extends('layouts.app')
@section('title', 'View Profile')
@section('main_class', 'narrow')

@section('content')
<h1>View Profile</h1>
<p class="sub">Your NGO staff account details.</p>

<div class="card">
    <table>
        <tr><th style="width:35%">User ID</th><td>{{ $user->userID }}</td></tr>
        <tr><th>Staff No</th><td>{{ $user->staffNo }}</td></tr>
        <tr><th>First name</th><td>{{ $user->SFName }}</td></tr>
        <tr><th>Last name</th><td>{{ $user->SLName }}</td></tr>
        <tr><th>Email</th><td>{{ $user->email }}</td></tr>
    </table>
</div>
@endsection