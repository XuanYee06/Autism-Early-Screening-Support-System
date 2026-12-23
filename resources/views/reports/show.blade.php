{{-- Parent Portal: one screening report (also downloadable as PDF) --}}
@extends('layouts.app')
@section('title', __('Screening report'))

@section('content')
@php($labels = ['LOW' => __('Low risk'), 'MEDIUM' => __('Medium risk'), 'HIGH' => __('High risk')])
@php($risk = $result?->riskLevel ?? $test->riskLevel)
@php($rows = $test->answerRows())
@php($atRisk = collect($rows)->where('isAtRisk', true))

<div class="page-head">
    <div>
        <p class="no-print"><a href="{{ route('reports.index') }}">&larr; {{ __('My Reports') }}</a></p>
        <h1>{{ __('M-CHAT-R Screening Report') }}</h1>
        <p class="sub">{{ $child?->Cname }} &middot; {{ $test->dateTaken->format('d M Y, h:i A') }}</p>
    </div>
    <div class="actions no-print">
        @if ($history->count() > 1)
            <a class="btn sec" href="{{ route('reports.compare', ['child' => $test->childID, 'b' => $test->testID]) }}">{{ __('Compare results') }}</a>
        @endif
        <button class="btn sec" type="button" onclick="window.print()">{{ __('Print') }}</button>
        <a class="btn" href="{{ route('reports.download', $test->testID) }}">{{ __('Download PDF') }}</a>
    </div>
</div>

<div class="kpis">
    <div class="kpi {{ ['LOW' => 'green', 'MEDIUM' => 'amber', 'HIGH' => 'red'][$risk] }}"><b>{{ $test->totalScore }} / {{ $test->getQuestionCount() ?: 20 }}</b><span>{{ __('Total score') }}</span></div>
    <div class="kpi {{ ['LOW' => 'green', 'MEDIUM' => 'amber', 'HIGH' => 'red'][$risk] }}"><b>{{ $labels[$risk] }}</b><span>{{ __('Risk level') }}</span></div>
    <div class="kpi"><b>{{ $test->childAgeInMonths }}</b><span>{{ __('Age at screening (months)') }}</span></div>
    <div class="kpi"><b>{{ $atRisk->count() }}</b><span>{{ __('At-risk answers') }}</span></div>
</div>

@include('reports.partials.explanation', ['test' => $test, 'risk' => $risk, 'child' => $child])

<div class="grid-3" style="margin-top:14px">
    <div class="card" style="margin:0">
        <h2>{{ __('Recommended next steps') }}</h2>
        <p>{{ $result?->communicationSummary }}</p>
        @if ($therapist)
            <div class="banner" style="margin:14px 0 0">
                <div><b>{{ __('Your child\'s therapist') }}:</b> {{ $therapist->fullName }} &middot; {{ $therapist->specialisation }}
                    <div class="hint">@if ($therapist->phoneNo){{ $therapist->phoneNo }} @endif @if ($therapist->email) &middot; {{ $therapist->email }} @endif @if ($therapist->centre) &middot; {{ $therapist->centre }} @endif</div></div>
            </div>
        @endif
        <p class="disc">{{ __('This is a screening result and not a medical diagnosis.') }}</p>
    </div>
    <div class="card" style="margin:0">
        <h2>{{ __('Score over time') }}</h2>
        @if ($history->count() < 2)
            <p class="muted small">{{ __('Screen again later to see how the score changes.') }}</p>
        @else
            @php($max = max(20, $history->max('totalScore')))
            @php($w = 260) @php($h = 120) @php($step = $w / max(1, $history->count() - 1))
            <svg viewBox="0 0 {{ $w + 20 }} {{ $h + 30 }}" width="100%" role="img" aria-label="{{ __('Score over time') }}">
                <rect x="10" y="{{ 10 + $h - $h * 2 / $max }}" width="{{ $w }}" height="{{ $h * 2 / $max }}" fill="#E3F4EA"/>
                <rect x="10" y="{{ 10 + $h - $h * 7 / $max }}" width="{{ $w }}" height="{{ $h * 5 / $max }}" fill="#FFF1DB"/>
                <rect x="10" y="10" width="{{ $w }}" height="{{ $h - $h * 7 / $max }}" fill="#FDE3E1"/>
                <polyline fill="none" stroke="#1E4E9C" stroke-width="2.5" points="@foreach ($history as $i => $h2){{ 10 + $i * $step }},{{ 10 + $h - $h * $h2->totalScore / $max }} @endforeach"/>
                @foreach ($history as $i => $h2)
                    <circle cx="{{ 10 + $i * $step }}" cy="{{ 10 + $h - $h * $h2->totalScore / $max }}" r="{{ $h2->testID === $test->testID ? 5 : 3.5 }}" fill="{{ $h2->testID === $test->testID ? '#0F2D5C' : '#1E4E9C' }}"><title>{{ $h2->dateTaken->format('d M Y') }}: {{ $h2->totalScore }}</title></circle>
                    <text x="{{ 10 + $i * $step }}" y="{{ $h + 26 }}" font-size="9" text-anchor="middle" fill="#6B7785">{{ $h2->dateTaken->format('d/m') }}</text>
                @endforeach
            </svg>
        @endif
    </div>
</div>

<div class="card">
    <div class="row">
        <h2 style="margin:0">{{ __('Answers') }}</h2>
        <label class="small" style="margin:0;font-weight:normal;display:flex;gap:6px;align-items:center"><input type="checkbox" id="onlyRisk" style="width:auto;min-height:0"> {{ __('Show only at-risk answers') }}</label>
    </div>
    <table style="margin-top:10px" id="answers">
        <thead><tr><th>#</th><th>{{ __('Question') }}</th><th>{{ __('Answer') }}</th><th></th></tr></thead>
        <tbody>
        @foreach ($rows as $r)
            <tr class="{{ $r['isAtRisk'] ? 'risk' : 'norisk' }}" @if ($r['isAtRisk']) style="background:#FFF6F5" @endif>
                <td>{{ $r['number'] }}</td>
                <td>{{ $r['question'] }}</td>
                <td><b>{{ $r['answer'] ? __($r['answer']) : '–' }}</b></td>
                <td>@if ($r['isAtRisk'])<span class="badge risk-high">{{ __('At-risk answer') }}</span>@endif</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="disc">{{ __('Each at-risk answer scores 1 point: 0–2 low risk, 3–7 medium risk, 8 or more high risk.') }}</p>
</div>

<script>
document.getElementById('onlyRisk').addEventListener('change', function () {
    document.querySelectorAll('#answers tr.norisk').forEach((tr) => { tr.hidden = this.checked; });
});
</script>
@endsection
