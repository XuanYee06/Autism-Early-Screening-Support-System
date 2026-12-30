{{-- NGO Admin Portal: notification inbox --}}
@extends('layouts.app')
@section('title', __('Notification inbox'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Notification inbox') }}</h1>
        <p class="sub">{{ __('You are alerted here whenever a new medium- or high-risk screening result is recorded.') }}</p>
    </div>
    <div class="actions">
        @if ($counts['unread'] > 0)
            <form method="POST" action="{{ route('ngo.inbox.readAll') }}">@csrf @method('PATCH')
                <button class="btn sm" type="submit">{{ __('Mark all as read') }} ({{ $counts['unread'] }})</button></form>
        @endif
        <a class="btn sm sec" href="{{ route('ngo.children.index', ['risk' => 'AT_RISK', 'therapist' => 'none', 'sort' => 'risk']) }}">{{ __('At risk, no therapist') }}</a>
    </div>
</div>

@php($labels = ['all' => __('All'), 'unread' => __('Unread'), 'HIGH' => __('High risk'), 'MEDIUM' => __('Medium risk')])
<nav class="seg-tabs" style="margin-bottom:12px">
    @foreach ($labels as $k => $label)
        <a href="{{ route('ngo.inbox.index', ['tab' => $k]) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ $label }}@if (($counts[$k] ?? 0) > 0) <span class="muted small">{{ $counts[$k] }}</span>@endif</a>
    @endforeach
</nav>

@if ($items->isNotEmpty())
    <form method="POST" action="{{ route('ngo.inbox.bulk') }}" id="inboxBulk">@csrf</form>
    <div class="bulkbar" data-bulk="inboxBulk">
        <label class="check" style="margin:0"><input type="checkbox" data-select-all> <span><b>{{ __('Select all') }}</b></span></label>
        <span class="muted small"><span data-count>0</span> {{ __('selected') }}</span>
        <span class="spacer"></span>
        <button class="btn sm sec" type="submit" form="inboxBulk" name="action" value="read" disabled>{{ __('Mark selected as read') }}</button>
        <button class="btn sm danger" type="submit" form="inboxBulk" name="action" value="delete" disabled data-confirm="{{ __('Delete the selected notifications from your inbox?') }}">{{ __('Delete selected') }}</button>
    </div>
@endif
<div class="card" style="padding:0;overflow:hidden">
    @forelse ($items as $item)
        @php($urg = strtolower($item->urgency))
        <div class="inbox-row selectable urg-{{ $urg }} {{ $item->isRead ? '' : 'unread' }}">
            <input type="checkbox" class="sel" name="ids[]" value="{{ $item->staffNotificationID }}" form="inboxBulk" aria-label="{{ __('Select') }}" style="margin-top:4px">
            <div class="ib-main">
                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:4px">
                    <span class="badge urg {{ $urg }}">{{ $item->urgency === 'URGENT' ? __('High risk') : __('Medium risk') }}</span>
                    @if ($item->child)<span class="chip">{{ $item->child->Cname }}</span>@endif
                    @unless ($item->isRead)<span class="badge new">{{ __('New') }}</span>@endunless
                    @if ($item->child)
                        @php($th = $item->child->currentAssignment?->therapist)
                        <span class="pill {{ $th ? 'ok' : 'no' }}">{{ $th ? __('Therapist now: :name', ['name' => $th->fullName]) : __('No therapist yet') }}</span>
                    @endif
                </div>
                <b>{{ $item->child ? __('New :risk result: :name', ['risk' => $item->urgency === 'URGENT' ? __('high-risk') : __('medium-risk'), 'name' => $item->child->Cname]) : $item->title }}</b>
                <div class="muted small" style="margin-top:3px">{{ $item->message }}</div>
                <div class="hint">{{ $item->createdDate->format('d M Y, h:i A') }} &middot; {{ $item->createdDate->diffForHumans() }}</div>
            </div>
            <div class="ib-acts">
                @if ($item->childID)
                    <form method="POST" action="{{ route('ngo.inbox.open', $item->staffNotificationID) }}">@csrf
                        <button class="btn sm" type="submit">{{ __('Open record') }}</button></form>
                @endif
                @unless ($item->isRead)
                    <form method="POST" action="{{ route('ngo.inbox.read', $item->staffNotificationID) }}">@csrf @method('PATCH')
                        <button class="btn sm sec" type="submit">{{ __('Mark as read') }}</button></form>
                @endunless
            </div>
        </div>
    @empty
        <div class="empty">{{ $tab === 'all' ? __('No notifications yet. New medium- and high-risk results will appear here.') : __('No notifications in this category.') }}</div>
    @endforelse
</div>
@if ($items->hasPages())
    <div class="pager">
        @if ($items->onFirstPage())<span class="dis">&lsaquo;</span>@else<a href="{{ $items->previousPageUrl() }}">&lsaquo;</a>@endif
        <span class="cur">{{ $items->currentPage() }}</span>
        @if ($items->hasMorePages())<a href="{{ $items->nextPageUrl() }}">&rsaquo;</a>@else<span class="dis">&rsaquo;</span>@endif
    </div>
@endif
@endsection
