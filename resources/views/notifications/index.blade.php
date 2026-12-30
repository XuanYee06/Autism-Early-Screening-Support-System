{{-- View Layer: NotificationView (P004, Figures 6.2.4.1–6.2.4.2) – categories, urgency, mark all, restore --}}
@extends('layouts.app')
@section('title', __('Notifications'))
@section('main_class', 'wide')

@section('content')
@if ($errors->has('notification'))
    <div class="alert e" role="alert">{{ $errors->first('notification') }}</div>
@endif
@php($tab = $tab ?? 'all')
@php($counts = $counts ?? [])
<div class="page-head">
    <div>
        <h1>{{ __('Notifications') }}</h1>
        <p class="sub">{{ __('Reminders about your child\'s screening results and messages from the NGO.') }}</p>
    </div>
    <div class="actions">
        @if (($counts['unread'] ?? 0) > 0 && $tab !== 'deleted')
            <form method="POST" action="{{ route('notifications.readAll') }}">@csrf @method('PATCH')
                <button class="btn sm" type="submit">{{ __('Mark all as read') }} ({{ $counts['unread'] }})</button>
            </form>
        @endif
        <a class="btn sm sec" href="{{ route('notifications.preferences') }}">{{ __('Preferences') }}</a>
    </div>
</div>

@if (! ($verified ?? true))
    <div class="banner"><span>{{ __('Verify your email to also get these notifications by email when you are not logged in.') }}</span>
        <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn sm" type="submit">{{ __('Send verification link') }}</button></form></div>
@elseif (! ($emailOn ?? false))
    <div class="banner"><span>{{ __('Email notifications are turned off.') }}</span><a class="btn sm sec" href="{{ route('notifications.preferences') }}">{{ __('Turn on') }}</a></div>
@endif

@php($tabLabels = ['all' => __('All'), 'unread' => __('Unread'), 'urgent' => __('Urgent'), 'SCREENING' => __('Screening'), 'FOLLOW_UP' => __('Follow-ups'), 'ANNOUNCEMENT' => __('NGO messages'), 'CHILD_ALERT' => __('Child alerts'), 'deleted' => __('Recently deleted')])
<nav class="seg-tabs" aria-label="{{ __('Filter notifications') }}" style="margin-bottom:12px">
    @foreach ($tabLabels as $k => $label)
        <a href="{{ route('notifications.index', ['tab' => $k]) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ $label }}@if (($counts[$k] ?? 0) > 0) <span class="muted small">{{ $counts[$k] }}</span>@endif</a>
    @endforeach
</nav>

@if ($notifications->isNotEmpty())
    {{-- Bulk actions: tick notifications (or Select all), then mark as read / delete / restore --}}
    <form method="POST" action="{{ route('notifications.bulk') }}" id="bulkForm">@csrf</form>
    <div class="bulkbar" data-bulk="bulkForm">
        <label class="check" style="margin:0"><input type="checkbox" data-select-all> <span><b>{{ __('Select all') }}</b></span></label>
        <span class="muted small"><span data-count>0</span> {{ __('selected') }}</span>
        <span class="spacer"></span>
        @if ($tab === 'deleted')
            <button class="btn sm" type="submit" form="bulkForm" name="action" value="restore" disabled>{{ __('Restore selected') }}</button>
        @else
            <button class="btn sm sec" type="submit" form="bulkForm" name="action" value="read" disabled>{{ __('Mark selected as read') }}</button>
            <button class="btn sm danger" type="submit" form="bulkForm" name="action" value="delete" disabled data-confirm="{{ __('Delete the selected notifications? You can restore them from Recently deleted.') }}">{{ __('Delete selected') }}</button>
        @endif
    </div>
@endif

@php($urgLabels = ['URGENT' => __('Urgent'), 'IMPORTANT' => __('Important'), 'INFO' => __('For your information')])
@php($catLabels = ['SCREENING' => __('Screening reminder'), 'FOLLOW_UP' => __('NGO follow-up'), 'ANNOUNCEMENT' => __('Message from the NGO'), 'CHILD_ALERT' => __('Alert from the board')])
@forelse ($notifications as $n)
    @php($urg = $n->urgencyLevel())
    @php($cat = $n->category())
    @php($kid = $n->aboutChild())
    @php($deleted = $tab === 'deleted')
    <div class="card note selectable urg-{{ strtolower($urg) }} {{ $n->getIsRead() || $deleted ? '' : 'unread' }}">
        <div class="row" style="align-items:flex-start">
            <div style="min-width:0;display:flex;gap:12px;align-items:flex-start">
            <input type="checkbox" class="sel" name="ids[]" value="{{ $n->getNotificationID() }}" form="bulkForm" aria-label="{{ __('Select') }}: {{ $n->title() }}">
            <div style="min-width:0">
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:6px">
                    <span class="badge urg {{ strtolower($urg) }}">{{ $urgLabels[$urg] }}</span>
                    <span class="pill">{{ $catLabels[$cat] }}</span>
                    @if ($kid)<span class="chip">{{ $kid->Cname }}</span>@endif
                </div>
                <b>@unless ($n->getIsRead() || $deleted)<span class="dot"></span>@endunless {{ $n->title() }}</b>
            </div>
            </div>
            @unless ($n->getIsRead() || $deleted)<span class="badge new">{{ __('New') }}</span>@endunless
        </div>
        <p style="margin:8px 0">{{ $n->getMessage() }}</p>
        @if ($cat === \App\Models\Notification::TYPE_FOLLOW_UP && $n->therapist)
            <div class="banner" style="margin:8px 0">
                <div><b>{{ __('Therapist assigned to') }} {{ $kid?->Cname }}:</b> {{ $n->therapist->fullName }} &middot; {{ $n->therapist->specialisation }}
                    <div class="hint">@if ($n->therapist->phoneNo){{ __('Tel.') }} {{ $n->therapist->phoneNo }}@endif @if ($n->therapist->email) &middot; {{ $n->therapist->email }}@endif @if ($n->therapist->centre) &middot; {{ $n->therapist->centre }}@endif</div>
                </div>
                @if ($n->therapist->phoneNo)<a class="btn sm" href="tel:{{ preg_replace('/[^0-9+]/', '', $n->therapist->phoneNo) }}">{{ __('Call') }}</a>@endif
            </div>
        @endif
        @if (! $deleted)
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                @if ($n->result && $n->result->testID)
                    <a class="btn sm ghost" href="{{ route('reports.show', $n->result->testID) }}">{{ __('View report') }}</a>
                @endif
                @if (! in_array($cat, [\App\Models\Notification::TYPE_ANNOUNCEMENT, \App\Models\Notification::TYPE_CHILD_ALERT], true) && $kid && $kid->isEligibleForScreening())
                    <a class="btn sm ghost" href="{{ route('screening.start', $kid->childID) }}">{{ __('Screen :name again', ['name' => $kid->CFName]) }}</a>
                @endif
            </div>
        @endif
        <div class="row" style="margin-top:8px">
            <span class="hint" style="margin:0">{{ $n->createdDate->format('d M Y, h:i A') }}@if ($deleted && $n->deletedAt) &middot; {{ __('Deleted') }} {{ \Illuminate\Support\Carbon::parse($n->deletedAt)->diffForHumans() }}@endif</span>
            <div style="display:flex;align-items:center;gap:14px">
                @if ($deleted)
                    <form method="POST" action="{{ route('notifications.restore', $n->getNotificationID()) }}">@csrf @method('PATCH')
                        <button class="btn sm sec" type="submit">{{ __('Restore') }}</button>
                    </form>
                @else
                    @if ($n->getIsRead())
                        <span class="hint" style="margin:0"><b>{{ __('Read') }}</b></span>
                    @else
                        <form method="POST" action="{{ route('notifications.read', $n->getNotificationID()) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn sm sec" type="submit">{{ __('Mark as read') }}</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('notifications.destroy', $n->getNotificationID()) }}"
                          onsubmit="return confirm('{{ __('Delete this notification? You can restore it from Recently deleted.') }}');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="linkbtn danger">{{ __('Delete') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@empty
    <div class="card empty">
        @if ($tab === 'deleted')
            {{ __('No deleted notifications.') }}
        @elseif ($tab === 'all')
            {{ __('No notifications are available.') }}
        @else
            {{ __('No notifications in this category.') }}
        @endif
    </div>
@endforelse
@endsection
