{{-- Parent Portal: My Reports – every screening, with view and PDF download --}}
@extends('layouts.app')
@section('title', __('My Reports'))

@section('content')
@php($labels = ['LOW' => __('Low risk'), 'MEDIUM' => __('Medium risk'), 'HIGH' => __('High risk')])
<div class="page-head">
    <div>
        <h1>{{ __('My Reports') }}</h1>
        <p class="sub">{{ __('Every M-CHAT-R screening you have done. Open a report or download it as a PDF.') }}</p>
    </div>
    <a class="btn" href="{{ route('screening.index') }}">{{ __('Start a new screening') }}</a>
</div>

@php($children = $children ?? collect())
@php($countsByChild = $countsByChild ?? collect())
@if ($children->count() > 1 || $countsByChild->max() > 1)
    <div class="row" style="margin-bottom:8px">
        @if ($children->count() > 1)
            <nav class="seg-tabs">
                <a href="{{ route('reports.index') }}" class="{{ ($childFilter ?? 0) === 0 ? 'on' : '' }}">{{ __('All children') }}</a>
                @foreach ($children as $c)
                    <a href="{{ route('reports.index', ['child' => $c->childID]) }}" class="{{ ($childFilter ?? 0) === $c->childID ? 'on' : '' }}">{{ $c->CFName }} <span class="muted small">{{ $countsByChild[$c->childID] ?? 0 }}</span></a>
                @endforeach
            </nav>
        @else <span></span>
        @endif
        @if ($countsByChild->max() > 1)
            <a class="btn sm ghost" href="{{ route('reports.compare', ($childFilter ?? 0) > 0 ? ['child' => $childFilter] : []) }}">{{ __('Compare results') }}</a>
        @endif
    </div>
@endif

{{-- Download all screening records and their distribution details, per child --}}
@php($myChildren = $myChildren ?? collect())
@if ($myChildren->isNotEmpty())
    <div class="card">
        <h2>{{ __('Download all records by child') }}</h2>
        <p class="muted small">{{ __('Every screening of the child, the risk level distribution, how often each question scored a point, and the answers of each screening.') }}</p>
        <table style="margin-top:8px">
            <thead><tr><th>{{ __('Child') }}</th><th class="num">{{ __('Screenings') }}</th><th>{{ __('Latest result') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($myChildren as $c)
                @php($n = $countsByChild[$c->childID] ?? 0)
                @php($lt = $tests->firstWhere('childID', $c->childID) ?? null)
                <tr>
                    <td><b>{{ $c->Cname }}</b></td>
                    <td class="num">{{ $n }}</td>
                    <td>@if ($lt)@php($lr = $lt->result?->riskLevel ?? $lt->riskLevel)<span class="badge risk-{{ strtolower($lr) }}">{{ ['LOW' => __('Low risk'), 'MEDIUM' => __('Medium risk'), 'HIGH' => __('High risk')][$lr] }}</span> {{ $lt->totalScore }} &middot; <span class="muted small">{{ $lt->dateTaken->format('d M Y') }}</span>@else<span class="muted small">{{ __('Not screened yet') }}</span>@endif</td>
                    <td style="text-align:right;white-space:nowrap">
                        @if ($n > 0)
                            <a class="btn sm" href="{{ route('reports.child', $c->childID) }}">{{ __('PDF') }}</a>
                            <a class="btn sm sec" href="{{ route('reports.child', ['childID' => $c->childID, 'format' => 'xlsx']) }}">{{ __('Excel') }}</a>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif

<div class="card">
    @if ($tests->isEmpty())
        <div class="empty">
            <p><b>{{ __('No reports yet') }}</b></p>
            <p class="small">{{ __('Your report appears here after you finish an M-CHAT-R screening.') }}</p>
        </div>
    @else
        <table>
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Child') }}</th><th>{{ __('Age') }}</th><th>{{ __('Score') }}</th><th>{{ __('Risk') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($tests as $t)
                @php($risk = $t->result?->riskLevel ?? $t->riskLevel)
                <tr data-href="{{ route('reports.show', $t->testID) }}">
                    <td>{{ $t->dateTaken->format('d M Y') }}<div class="hint">{{ $t->dateTaken->format('h:i A') }}</div></td>
                    <td><b>{{ $t->child?->Cname }}</b></td>
                    <td>{{ $t->childAgeInMonths }} {{ __('months') }}</td>
                    <td><b>{{ $t->totalScore }}</b> / {{ $t->getQuestionCount() ?: 20 }}</td>
                    <td><span class="badge risk-{{ strtolower($risk) }}">{{ $labels[$risk] }}</span></td>
                    <td style="text-align:right;white-space:nowrap">
                        <a class="btn sm sec" href="{{ route('reports.show', $t->testID) }}">{{ __('View') }}</a>
                        <a class="btn sm" href="{{ route('reports.download', $t->testID) }}">{{ __('Download PDF') }}</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
