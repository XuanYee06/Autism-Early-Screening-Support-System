{{-- View Layer: AnalyticsView (P004, Figures 6.2.4.4–6.2.4.5) --}}
@extends('layouts.app')
@section('title', 'Screening Statistics')

@section('content')
<h1 style="text-align:center">Screening Statistics</h1>
<p class="sub" style="text-align:center">Summary of the completed M-CHAT-R screenings.</p>

@if ($error)
    <div class="alert e" role="alert">{{ $error }}</div>
@elseif ($report['totalResults'] === 0)
    <div class="card"><p class="sub" style="margin:0">{{ \App\Http\Controllers\AnalyticsController::NO_RECORDS }}</p>
        <a class="btn sec" style="margin-top:14px" href="{{ route('ngo.dashboard') }}">Back to dashboard</a></div>
@else
    <div class="stats">
        <div class="card stat"><b>{{ $report['childrenScreened'] }}</b><span>Children screened</span></div>
        <div class="card stat"><b>{{ $report['totalResults'] }}</b><span>Screening results</span></div>
        <div class="card stat"><b>{{ $report['mediumOrHigh'] }}</b><span>Medium or high risk</span></div>
    </div>

    <div class="card">
        <h2 style="color:var(--brand)">Risk distribution</h2>
        @foreach (['LOW' => 'Low risk', 'MEDIUM' => 'Medium risk', 'HIGH' => 'High risk'] as $level => $label)
            @php($d = $report['distribution'][$level])
            <div class="bar-row">
                <span class="bar-label">{{ $label }}</span>
                <span class="bar"><span class="fill {{ strtolower($level) }}" style="width:{{ $d['percent'] }}%"></span></span>
                <span class="bar-val"><b>{{ $d['count'] }}</b> ({{ $d['percent'] }}%)</span>
            </div>
        @endforeach
        <p class="disc">The risk distribution is counted from the screening results. Only totals are shown; no child or parent details.</p>
    </div>
@endif
@endsection
