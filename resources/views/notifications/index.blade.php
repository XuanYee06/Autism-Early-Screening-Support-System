{{-- View Layer: NotificationView (P004, Figures 6.2.4.1–6.2.4.2) --}}
@extends('layouts.app')
@section('title', 'Notifications')
@section('main_class', 'narrow wide')

@section('content')
@if ($errors->has('notification'))
    <div class="alert e" role="alert">{{ $errors->first('notification') }}</div>
@endif
<h1 style="text-align:center">Notifications</h1>
<p class="sub" style="text-align:center">Reminders about your child's screening results.</p>

@forelse ($notifications as $n)
    <div class="card note {{ $n->getIsRead() ? '' : 'unread' }}">
        <div class="row">
            <b>@unless ($n->getIsRead())<span class="dot"></span>@endunless Screening reminder</b>
            @unless ($n->getIsRead())<span class="badge new">New</span>@endunless
        </div>
        <p style="margin:8px 0">{{ $n->getMessage() }}</p>
        <div class="row">
            <span class="hint" style="margin:0">{{ $n->createdDate->format('d M Y, h:i A') }}</span>
            @if ($n->getIsRead())
                <span class="hint" style="margin:0"><b>Read</b></span>
            @else
                <form method="POST" action="{{ route('notifications.read', $n->getNotificationID()) }}">
                    @csrf
                    @method('PATCH')
                    <button class="btn sm sec" type="submit">Mark as read</button>
                </form>
            @endif
        </div>
    </div>
@empty
    <div class="card"><p class="sub" style="margin:0">No notifications are available.</p></div>
@endforelse
@endsection
