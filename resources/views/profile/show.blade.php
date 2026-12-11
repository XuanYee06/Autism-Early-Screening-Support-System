{{-- View Layer: ProfilePage – the parent's account details and children --}}
@extends('layouts.app')
@section('title', 'View Profile')

@section('content')
<div class="row">
    <div>
        <h1>View Profile</h1>
        <p class="sub">Your account details and your children.</p>
    </div>
    <a class="btn" href="{{ route('profile.edit') }}">Edit profile</a>
</div>

<div class="card">
    <table>
        <tr><th style="width:35%">User ID</th><td>{{ $user->userID }}</td></tr>
        <tr><th>First name</th><td>{{ $user->PFName }}</td></tr>
        <tr><th>Last name</th><td>{{ $user->PLName }}</td></tr>
        <tr><th>Email</th><td>{{ $user->email }}</td></tr>
        <tr><th>Phone number</th><td>{{ $user->phoneNo ?: 'Not provided yet' }}</td></tr>
        <tr><th>Street</th><td>{{ $user->street ?: 'Not provided yet' }}</td></tr>
        <tr><th>City</th><td>{{ $user->city ?: 'Not provided yet' }}</td></tr>
        <tr><th>Postcode</th><td>{{ $user->postcode ?: 'Not provided yet' }}</td></tr>
    </table>
    @if ($user->getFullAddress() === null)
        <p class="hint">Please add your address with Edit profile. It is needed before you can add a child, because each child's home address is copied from it.</p>
    @endif
</div>

<h2 style="margin:26px 0 10px">My children</h2>
<div class="card">
    @if ($children->isEmpty())
        <p class="sub" style="margin:0">No child profiles yet.</p>
    @else
        <table>
            <thead><tr><th>Name</th><th>IC / MyKid No.</th><th>Date of birth</th><th>Relationship</th></tr></thead>
            <tbody>
            @foreach ($children as $child)
                <tr>
                    <td><a href="{{ route('children.show', $child->childID) }}"><b>{{ $child->Cname }}</b></a></td>
                    <td>{{ $child->childIC }}</td>
                    <td>{{ $child->DOB->format('d M Y') }}</td>
                    <td>{{ $child->relationship }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection