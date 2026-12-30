{{-- NGO Admin Portal: one therapist and the children they track --}}
@extends('layouts.app')
@section('title', $therapist->fullName)

@section('content')
@php($labels = ['LOW' => __('Low'), 'MEDIUM' => __('Medium'), 'HIGH' => __('High')])
<p><a href="{{ route('ngo.therapists.index') }}">&larr; {{ __('Therapists') }}</a></p>
<div class="page-head">
    <div>
        <h1>{{ $therapist->fullName }} @unless ($therapist->isActive)<span class="badge risk-high">{{ __('Inactive') }}</span>@endunless</h1>
        <p class="sub">{{ $therapist->specialisation }} @if ($therapist->centre) &middot; {{ $therapist->centre }} @endif</p>
    </div>
    <div class="actions">
        <a class="btn" href="{{ route('ngo.therapists.report', $therapist->therapistID) }}">{{ __('Caseload report (PDF)') }}</a>
        <a class="btn sec" href="{{ route('ngo.therapists.edit', $therapist->therapistID) }}">{{ __('Edit') }}</a>
        <form method="POST" action="{{ route('ngo.therapists.toggle', $therapist->therapistID) }}">@csrf @method('PATCH')
            <button class="btn sec" type="submit">{{ $therapist->isActive ? __('Deactivate') : __('Reactivate') }}</button></form>
    </div>
</div>

<div class="kpis">
    <div class="kpi"><b>{{ $rows->count() }} / {{ $therapist->maxCaseload }}</b><span>{{ __('Children tracked') }}</span></div>
    <div class="kpi red"><b>{{ $rows->where('latestRisk', 'HIGH')->count() }}</b><span>{{ __('High risk') }}</span></div>
    <div class="kpi amber"><b>{{ $rows->where('latestRisk', 'MEDIUM')->count() }}</b><span>{{ __('Medium risk') }}</span></div>
    <div class="kpi"><b style="font-size:15px">{{ $therapist->phoneNo ?: '–' }}</b><span>{{ $therapist->email ?: __('No email') }}</span></div>
</div>

<div>
    <div class="card" style="margin:0">
        <h2>{{ __('Children tracked') }}</h2>
        @if ($rows->isEmpty())
            <div class="empty">{{ __('No children assigned yet.') }}</div>
        @else
            <table>
                <thead><tr><th>{{ __('Child') }}</th><th>{{ __('Age') }}</th><th>{{ __('Latest risk') }}</th><th>{{ __('Score') }}</th><th>{{ __('Last screened') }}</th><th>{{ __('Screenings') }}</th><th>{{ __('Screening') }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($rows as $r)
                    <tr data-href="{{ route('ngo.children.show', $r->child->childID) }}">
                        <td><a href="{{ route('ngo.children.show', $r->child->childID) }}"><b>{{ $r->child->Cname }}</b></a><div class="hint">{{ $r->parent?->Pname }}</div></td>
                        <td>{{ $r->ageInMonths }} {{ __('m') }}</td>
                        <td>@if ($r->latestRisk)<span class="badge risk-{{ strtolower($r->latestRisk) }}">{{ $labels[$r->latestRisk] }}</span>@else<span class="muted small">{{ __('Not screened') }}</span>@endif</td>
                        <td>{{ $r->latestScore ?? '–' }}</td>
                        <td>{{ $r->latestDate?->format('d M Y') ?? '–' }}</td>
                        <td>{{ $r->screeningCount }}</td>
                        <td>@include('children.partials.eligibility', ['child' => $r->child, 'compact' => true])</td>
                        <td style="text-align:right;white-space:nowrap">
                            <a class="btn sm ghost" href="{{ route('ngo.children.show', $r->child->childID) }}#history">{{ __('History') }}</a>
                            <a class="btn sm sec" href="{{ route('ngo.children.record', $r->child->childID) }}">{{ __('PDF') }}</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <div class="card" style="margin-top:14px;max-width:560px">
        <h2>{{ __('Assign a child') }}</h2>
        @if (! $therapist->isActive)
            <p class="muted small">{{ __('Reactivate this therapist to assign children.') }}</p>
        @elseif ($unassigned->isEmpty())
            <p class="muted small">{{ __('Every child already has a therapist.') }}</p>
        @else
            <p class="muted small">{{ __('Children without a therapist, highest risk first.') }}</p>
            <form method="POST" id="assignForm" action="">
                @csrf
                <input type="hidden" name="therapistID" value="{{ $therapist->therapistID }}">
                <select id="assignChild" required>
                    <option value="">{{ __('Choose a child…') }}</option>
                    @foreach ($unassigned as $r)
                        <option value="{{ route('ngo.children.assign', $r->child->childID) }}">{{ $r->child->Cname }}{{ $r->latestRisk ? ' – ' . $labels[$r->latestRisk] : '' }}</option>
                    @endforeach
                </select>
                <button class="btn block" type="submit">{{ __('Assign to') }} {{ $therapist->fullName }}</button>
            </form>
            <script>
                document.getElementById('assignForm').addEventListener('submit', function (e) {
                    const url = document.getElementById('assignChild').value;
                    if (!url) { e.preventDefault(); return; }
                    this.action = url;
                });
            </script>
        @endif
    </div>
</div>
@endsection
