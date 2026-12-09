{{-- View Layer: ParentDashboardPage (UC01 postcondition, Figures 6.2.1.6 and 6.2.1.11) --}}
@extends('layouts.app')
@section('title', 'Parent Dashboard')

@section('content')
<h1>Welcome, {{ $authUser->fullName }}</h1>
<p class="sub">Your children and what you can do next.</p>

@if (($unreadCount ?? 0) > 0)
    {{-- P004 notification banner (Section 6.1) --}}
    <div class="banner" role="status">
        <span>You have <b>{{ $unreadCount }}</b> new screening {{ $unreadCount === 1 ? 'reminder' : 'reminders' }}.</span>
        <a class="btn sm" href="{{ route('notifications.index') }}">View</a>
    </div>
@endif

<div class="card">
    <div class="row">
        <h2>My children</h2>
        <a class="btn" href="{{ route('children.create') }}">+ Add child profile</a>
    </div>

    @if ($children->isEmpty())
        <p class="sub" style="margin-top:12px">You have not added a child yet. Add a profile before starting the M-CHAT-R screening.</p>
    @else
        <table style="margin-top:12px">
            <thead><tr><th>Child</th><th>Age</th><th></th></tr></thead>
            <tbody>
            @foreach ($children as $child)
                <tr>
                    <td><b>{{ $child->childName }}</b></td>
                    <td>{{ $child->getAgeInMonths() }} months</td>
                    <td style="text-align:right;white-space:nowrap">
                        <a href="{{ route('children.show', $child->childID) }}">View profile</a>
                        &nbsp;&middot;&nbsp; <a href="{{ route('screening.start', $child->childID) }}">M-CHAT-R test</a>
                        &nbsp;&middot;&nbsp; <a href="{{ route('communication.board', $child->childID) }}">AAC board</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
    <p class="disc">M-CHAT-R results are early screening information only and are not a medical diagnosis.</p>
</div>
@endsection
