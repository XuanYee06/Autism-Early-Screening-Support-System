{{-- NGO Admin Portal: all children – search, filter, sort, open a record, export --}}
@extends('layouts.app')
@section('title', __('Children Records'))

@section('content')
@php($labels = ['LOW' => __('Low'), 'MEDIUM' => __('Medium'), 'HIGH' => __('High')])
@php($active = collect($filters)->except('sort')->filter(fn ($v) => $v !== '' && $v !== null))
<div class="page-head">
    <div>
        <h1>{{ __('Children Records') }}</h1>
        <p class="sub">{{ __('Search, sort and filter every registered child. Click a row to open the screening records.') }}</p>
    </div>
    <div class="actions">
        <a class="btn sec" href="{{ route('ngo.export', array_filter($filters)) }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:6px"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18"/></svg>{{ __('Export to Excel') }}</a>
        <a class="btn" href="{{ route('ngo.report', ['period' => 'summary']) }}">{{ __('Download report') }}</a>
    </div>
</div>

<form class="card" method="GET" action="{{ route('ngo.children.index') }}" id="filterForm" style="padding:18px 20px">
    <div class="filters">
        <div>
            <label for="q">{{ __('Search') }}</label>
            <input id="q" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Child name, MyKid, parent name or email') }}" autocomplete="off">
        </div>
        <div>
            <label for="risk">{{ __('Risk (latest)') }}</label>
            <select id="risk" name="risk">
                <option value="">{{ __('All') }}</option>
                @foreach ($riskFilters as $k => $v)<option value="{{ $k }}" @selected($filters['risk'] === $k)>{{ __($v) }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="age">{{ __('Age') }}</label>
            <select id="age" name="age">
                <option value="">{{ __('All ages') }}</option>
                @foreach ($ageFilters as $k => $v)<option value="{{ $k }}" @selected($filters['age'] === $k)>{{ __($v) }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="therapist">{{ __('Therapist') }}</label>
            <select id="therapist" name="therapist">
                <option value="">{{ __('Any') }}</option>
                <option value="none" @selected($filters['therapist'] === 'none')>{{ __('Not assigned') }}</option>
                @foreach ($therapists as $t)<option value="{{ $t->therapistID }}" @selected($filters['therapist'] === (string) $t->therapistID)>{{ $t->fullName }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="gender">{{ __('Gender') }}</label>
            <select id="gender" name="gender">
                <option value="">{{ __('All') }}</option>
                <option value="Male" @selected($filters['gender'] === 'Male')>{{ __('Male') }}</option>
                <option value="Female" @selected($filters['gender'] === 'Female')>{{ __('Female') }}</option>
            </select>
        </div>
        <div>
            <label for="sort">{{ __('Sort by') }}</label>
            <select id="sort" name="sort">
                @foreach ($sorts as $k => $v)<option value="{{ $k }}" @selected($filters['sort'] === $k)>{{ __($v) }}</option>@endforeach
            </select>
        </div>
    </div>
    <div class="row" style="margin-top:12px">
        <span class="muted small">{{ trans_choice(':count child found|:count children found', $rows->total(), ['count' => $rows->total()]) }}
            @if ($active->isNotEmpty()) &middot; <a href="{{ route('ngo.children.index', ['sort' => $filters['sort']]) }}">{{ __('Clear filters') }}</a>@endif</span>
        <div class="actions">
            <a class="btn sm sec" href="{{ route('ngo.children.index', ['risk' => 'AT_RISK', 'therapist' => 'none', 'sort' => 'risk']) }}">{{ __('At risk, no therapist') }}</a>
            <a class="btn sm sec" href="{{ route('ngo.children.index', ['risk' => 'HIGH', 'sort' => 'risk']) }}">{{ __('High risk') }}</a>
            <noscript><button class="btn sm" type="submit">{{ __('Apply') }}</button></noscript>
        </div>
    </div>
</form>

<div class="card" style="padding:8px 0 14px">
    @if ($rows->isEmpty())
        <div class="empty"><b>{{ __('No children match these filters.') }}</b></div>
    @else
        <div style="overflow-x:auto">
        <table>
            <thead><tr>
                <th style="padding-left:22px">{{ __('Child') }}</th><th>{{ __('Age') }}</th><th>{{ __('Parent') }}</th>
                <th>{{ __('Latest risk') }}</th><th>{{ __('Score') }}</th><th>{{ __('Screenings') }}</th><th>{{ __('Last screened') }}</th><th>{{ __('Therapist') }}</th>
            </tr></thead>
            <tbody>
            @foreach ($rows as $r)
                <tr data-href="{{ route('ngo.children.show', $r->child->childID) }}">
                    <td style="padding-left:22px"><a href="{{ route('ngo.children.show', $r->child->childID) }}"><b>{{ $r->child->Cname }}</b></a>
                        <div class="hint">{{ $r->child->childIC }} &middot; {{ __($r->child->gender) }}</div></td>
                    <td>{{ $r->ageInMonths }} {{ __('m') }}<div>@if ($r->eligible)<span class="pill ok">{{ __('Eligible') }}</span>@else<span class="pill no">{{ __('Not eligible') }}</span>@endif</div></td>
                    <td>{{ $r->parent?->Pname }}<div class="hint">{{ $r->parent?->parentCode }} &middot; {{ $r->parent?->phoneNo }}</div></td>
                    <td>@if ($r->latestRisk)<span class="badge risk-{{ strtolower($r->latestRisk) }}">{{ $labels[$r->latestRisk] }}</span>@else<span class="muted small">{{ __('Not screened') }}</span>@endif</td>
                    <td>{{ $r->latestScore ?? '–' }}</td>
                    <td>{{ $r->screeningCount }}</td>
                    <td>{{ $r->latestDate?->format('d M Y') ?? '–' }}</td>
                    <td>@if ($r->therapist){{ $r->therapist->fullName }}@else<span class="muted small">{{ __('Not assigned') }}</span>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        @if ($rows->lastPage() > 1)
            <div class="pager" style="padding:0 20px">
                @if ($rows->onFirstPage())<span class="dis">&lsaquo;</span>@else<a href="{{ $rows->previousPageUrl() }}">&lsaquo;</a>@endif
                @for ($p = 1; $p <= $rows->lastPage(); $p++)
                    @if ($p === $rows->currentPage())<span class="cur">{{ $p }}</span>@else<a href="{{ $rows->url($p) }}">{{ $p }}</a>@endif
                @endfor
                @if ($rows->hasMorePages())<a href="{{ $rows->nextPageUrl() }}">&rsaquo;</a>@else<span class="dis">&rsaquo;</span>@endif
            </div>
        @endif
    @endif
</div>

<script>
(function () {
    // Filters apply as soon as they change; the search box waits until typing stops.
    const form = document.getElementById('filterForm');
    form.querySelectorAll('select').forEach((s) => s.addEventListener('change', () => form.submit()));
    let t;
    const q = document.getElementById('q');
    q.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => form.submit(), 500); });
    if (q.value) { q.focus(); q.setSelectionRange(q.value.length, q.value.length); }
})();
</script>
@endsection
