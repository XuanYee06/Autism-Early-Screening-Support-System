{{-- View Layer: RiskResultPage (P002, Figure 6.2.2.4) --}}
@extends('layouts.app')
@section('title', 'Screening result')

@section('content')
@php($labels = ['LOW' => 'Low risk', 'MEDIUM' => 'Medium risk', 'HIGH' => 'High risk'])
<h1>Screening result</h1>
<p class="sub">For {{ $child->Cname }} &middot; {{ $test->dateTaken->format('d M Y') }}</p>

<div class="card">
    <div style="display:flex;align-items:baseline;gap:12px">
        <span class="score">{{ $test->totalScore }}</span><span class="sub" style="margin:0">out of {{ $test->getQuestionCount() ?: 20 }}</span>
        <span class="badge risk-{{ strtolower($result->riskLevel) }}">{{ $labels[$result->riskLevel] }}</span>
    </div>

    <h2 style="margin-top:16px">Recommended next steps</h2>
    <p>{{ $result->communicationSummary }}</p>

    @if ($reminderError)
        <div class="alert e" role="alert">{{ $reminderError }}</div>
    @elseif ($result->needsReminder() && $result->followUpCount > 0)
        <div class="alert ok" role="status">A follow-up reminder has been created for you.</div>
    @endif

    <div class="actions" style="margin-top:14px">
        <a class="btn" href="{{ route('screening.index') }}">Back to screening</a>
        <a class="btn ghost" href="{{ route('reports.show', $test->testID) }}">{{ __('View full report') }}</a>
        <a class="btn sec" href="{{ route('reports.download', $test->testID) }}">{{ __('Download PDF') }}</a>
    </div>
    <p class="disc">M-CHAT-R results are early screening information only and are not a medical diagnosis.</p>
</div>

@include('reports.partials.explanation', ['test' => $test, 'risk' => $result->riskLevel, 'child' => $child])
@endsection
