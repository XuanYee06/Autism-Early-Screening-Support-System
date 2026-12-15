
{{-- View Layer: AnalyticsView (P004, Figures 6.2.4.4–6.2.4.5) --}}
@extends('layouts.app')
@section('title', 'Screening Statistics')

@section('content')
<h1 style="text-align:center">Screening Statistics</h1>
<p class="sub" style="text-align:center">Summary of the completed M-CHAT-R screenings.</p>

@if ($error)
    <div class="alert e" role="alert">{{ $error }}</div>
@elseif ($report['totalResults'] === 0)
    <div class="card">
        <p class="sub" style="margin:0">{{ \App\Http\Controllers\AnalyticsController::NO_RECORDS }}</p>
        <a class="btn sec" style="margin-top:14px" href="{{ route('ngo.dashboard') }}">Back to dashboard</a>
    </div>
@else
    {{-- EXISTING FEATURE: Statistics cards --}}
    <div class="stats">
        <div class="card stat"><b>{{ $report['childrenScreened'] }}</b><span>Children screened</span></div>
        <div class="card stat"><b>{{ $report['totalResults'] }}</b><span>Screening results</span></div>
        <div class="card stat"><b>{{ $report['mediumOrHigh'] }}</b><span>Medium or high risk</span></div>
    </div>

    {{-- EXISTING FEATURE: Risk distribution --}}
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
        <p class="disc">The risk distribution is counted from all screening results. The following lists show each child's latest screening result.</p>
    </div>

    {{-- NEW FEATURE: Children with HIGH risk --}}
    <div class="card">
        <h2 style="color:#c0392b">High Risk Children</h2>
        <p class="sub">Children whose latest screening result shows high risk.</p>

        @php($highResults = $atRiskResults->where('riskLevel', 'HIGH'))

        @if ($highResults->isEmpty())
            <p class="sub">No children currently have a high-risk latest screening result.</p>
        @else
            <div style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse">
                    <thead>
                        <tr>
                            <th style="text-align:left;padding:10px">Child Name</th>
                            <th style="text-align:left;padding:10px">Parent Name</th>
                            <th style="text-align:left;padding:10px">Screening Date</th>
                            <th style="text-align:left;padding:10px">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($highResults as $result)
                            <tr>
                                <td style="padding:10px">{{ $result->child?->Cname ?? 'N/A' }}</td>
                                <td style="padding:10px">{{ $result->child?->parent?->Pname ?? 'N/A' }}</td>
                                <td style="padding:10px">
                                    {{ $result->reportDate?->format('d/m/Y') ?? 'N/A' }}
                                </td>
                                <td style="padding:10px">
                                    <a class="btn" href="{{ route('ngo.notifications.create', ['parentID' => $result->parentID]) }}">
                                        Send Notification
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- NEW FEATURE: Children with MEDIUM risk --}}
    <div class="card">
        <h2 style="color:#d68910">Medium Risk Children</h2>
        <p class="sub">Children whose latest screening result shows medium risk.</p>

        @php($mediumResults = $atRiskResults->where('riskLevel', 'MEDIUM'))

        @if ($mediumResults->isEmpty())
            <p class="sub">No children currently have a medium-risk latest screening result.</p>
        @else
            <div style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse">
                    <thead>
                        <tr>
                            <th style="text-align:left;padding:10px">Child Name</th>
                            <th style="text-align:left;padding:10px">Parent Name</th>
                            <th style="text-align:left;padding:10px">Screening Date</th>
                            <th style="text-align:left;padding:10px">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($mediumResults as $result)
                            <tr>
                                <td style="padding:10px">{{ $result->child?->Cname ?? 'N/A' }}</td>
                                <td style="padding:10px">{{ $result->child?->parent?->Pname ?? 'N/A' }}</td>
                                <td style="padding:10px">
                                    {{ $result->reportDate?->format('d/m/Y') ?? 'N/A' }}
                                </td>
                                <td style="padding:10px">
                                    <a class="btn" href="{{ route('ngo.notifications.create', ['parentID' => $result->parentID]) }}">
                                        Send Notification
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

@endif
@endsection
