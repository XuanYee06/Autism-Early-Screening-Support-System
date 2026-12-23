{{-- Weekly, monthly and detailed statistics (tabs on the NGO statistics page). --}}
@php($tab = $tab ?? 'summary')
@if (empty($overview))
    <div class="alert e">{{ \App\Http\Controllers\AnalyticsController::LOAD_ERROR }}</div>
@elseif ($tab === 'weekly' || $tab === 'monthly')
    @php($sum = collect($periodSeries))
    <div class="kpis">
        <div class="kpi"><b>{{ $sum->sum('total') }}</b><span>{{ $tab === 'weekly' ? __('Screenings in 8 weeks') : __('Screenings in 12 months') }}</span></div>
        <div class="kpi red"><b>{{ $sum->sum('HIGH') }}</b><span>{{ __('High-risk results') }}</span></div>
        <div class="kpi amber"><b>{{ $sum->sum('MEDIUM') }}</b><span>{{ __('Medium-risk results') }}</span></div>
        <div class="kpi"><b>{{ $sum->sum('newParents') }}</b><span>{{ __('New parent accounts') }}</span></div>
    </div>
    <div class="card">
        <div class="row">
            <h2 style="margin:0">{{ $tab === 'weekly' ? __('Screenings per week') : __('Screenings per month') }}</h2>
            <a class="btn sm sec" href="{{ route('ngo.report', ['period' => $tab]) }}">{{ __('Download PDF') }}</a>
        </div>
        @include('ngo.partials.bar-chart', ['series' => $periodSeries])
    </div>
    <div class="card" style="overflow-x:auto">
        <table>
            <thead><tr><th>{{ $tab === 'weekly' ? __('Week') : __('Month') }}</th><th>{{ __('Screenings') }}</th><th>{{ __('Children') }}</th><th>{{ __('Low') }}</th><th>{{ __('Medium') }}</th><th>{{ __('High') }}</th><th>{{ __('Average score') }}</th><th>{{ __('New parents') }}</th></tr></thead>
            <tbody>
            @foreach (array_reverse($periodSeries) as $b)
                <tr><td><b>{{ $b['longLabel'] }}</b></td><td>{{ $b['total'] }}</td><td>{{ $b['children'] }}</td><td>{{ $b['LOW'] }}</td><td>{{ $b['MEDIUM'] }}</td><td>{{ $b['HIGH'] }}</td><td>{{ $b['averageScore'] ?? '–' }}</td><td>{{ $b['newParents'] }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
@elseif ($tab === 'detailed')
    @php($cov = $detailed['followUpCoverage'])
    @php($covPct = $cov['atRisk'] > 0 ? round($cov['withTherapist'] * 100 / $cov['atRisk']) : 0)
    @php([$lowMax, $mediumMax] = \App\Models\ScreeningTest::cutOffs())
    @php($pct = fn ($n, $d) => $d > 0 ? round($n * 100 / $d) : 0)

    <div class="report-head">
        <div>
            <h2 style="margin:0">{{ __('Detailed report') }}</h2>
            <p class="muted small" style="margin:2px 0 0">{{ __('Based on the latest result of each child, as of :date.', ['date' => now()->format('d M Y')]) }}</p>
        </div>
        <a class="btn sm" href="{{ route('ngo.report', ['period' => 'detailed']) }}">{{ __('Download PDF') }}</a>
    </div>

    <div class="kpis">
        <div class="kpi"><b>{{ $overview['childrenScreened'] }} <span style="font-size:15px;color:#6B7785">/ {{ $overview['registeredChildren'] }}</span></b><span>{{ __('Children screened / registered') }}</span></div>
        <div class="kpi"><b>{{ $overview['averageScore'] ?? '–' }}</b><span>{{ __('Average score') }}</span></div>
        <div class="kpi red"><b>{{ $cov['atRisk'] }}</b><span>{{ __('Children at medium or high risk') }}</span></div>
        <div class="kpi {{ $covPct < 100 ? 'amber' : 'green' }}"><b>{{ $covPct }}%</b><span>{{ __('At-risk children with a therapist') }}</span></div>
    </div>

    {{-- 1. Risk by group --}}
    <div class="card report-sec" data-group-tabs>
        <div class="row">
            <h2 style="margin:0"><span class="secno">1</span>{{ __('Risk by group') }}</h2>
            <nav class="seg-tabs" role="tablist">
                @foreach (['byGender' => __('Gender'), 'byAge' => __('Age at screening'), 'byState' => __('State')] as $key => $label)
                    <a href="#" role="tab" data-group="{{ $key }}" class="{{ $loop->first ? 'on' : '' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>
        @foreach (['byGender', 'byAge', 'byState'] as $key)
            @php($data = $detailed[$key])
            <div data-group-panel="{{ $key }}" @unless ($loop->first) hidden @endunless>
                @if (empty($data))
                    <div class="empty">{{ __('No screening results yet.') }}</div>
                @else
                    @php($tot = ['total' => array_sum(array_column($data, 'total')), 'LOW' => array_sum(array_column($data, 'LOW')), 'MEDIUM' => array_sum(array_column($data, 'MEDIUM')), 'HIGH' => array_sum(array_column($data, 'HIGH'))])
                    <table class="rtable">
                        <thead><tr><th>{{ __('Group') }}</th><th class="num">{{ __('Children') }}</th><th class="num">{{ __('Low') }}</th><th class="num">{{ __('Medium') }}</th><th class="num">{{ __('High') }}</th><th class="num">{{ __('At risk') }}</th><th style="width:28%">{{ __('Share of results') }}</th></tr></thead>
                        <tbody>
                        @foreach ($data as $name => $d)
                            <tr>
                                <td><b>{{ __($name) }}</b></td>
                                <td class="num">{{ $d['total'] }}</td>
                                <td class="num">{{ $d['LOW'] }}</td>
                                <td class="num">{{ $d['MEDIUM'] }}</td>
                                <td class="num">{{ $d['HIGH'] }}</td>
                                <td class="num"><b>{{ $pct($d['MEDIUM'] + $d['HIGH'], $d['total']) }}%</b></td>
                                <td><div class="stack" title="{{ __('Low') }} {{ $d['LOW'] }} · {{ __('Medium') }} {{ $d['MEDIUM'] }} · {{ __('High') }} {{ $d['HIGH'] }}">
                                    <span class="low" style="width:{{ $pct($d['LOW'], $d['total']) }}%"></span><span class="medium" style="width:{{ $pct($d['MEDIUM'], $d['total']) }}%"></span><span class="high" style="width:{{ 100 - $pct($d['LOW'], $d['total']) - $pct($d['MEDIUM'], $d['total']) }}%"></span>
                                </div></td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot><tr><td>{{ __('Total') }}</td><td class="num">{{ $tot['total'] }}</td><td class="num">{{ $tot['LOW'] }}</td><td class="num">{{ $tot['MEDIUM'] }}</td><td class="num">{{ $tot['HIGH'] }}</td><td class="num">{{ $pct($tot['MEDIUM'] + $tot['HIGH'], $tot['total']) }}%</td><td></td></tr></tfoot>
                    </table>
                @endif
            </div>
        @endforeach
        <div class="legend"><span><i class="low"></i>{{ __('Low') }} (0–{{ $lowMax }})</span><span><i class="medium"></i>{{ __('Medium') }} ({{ $lowMax + 1 }}–{{ $mediumMax }})</span><span><i class="high"></i>{{ __('High') }} ({{ $mediumMax + 1 }}+)</span></div>
    </div>

    <div class="grid-3" style="margin-top:14px">
        {{-- 2. Score distribution --}}
        <div class="card report-sec" style="margin:0">
            <h2><span class="secno">2</span>{{ __('Score distribution') }} <span class="muted small">({{ __('all screenings') }})</span></h2>
            @php($hist = $detailed['histogram'])
            @php($hmax = max(1, max($hist)))
            @php($bands = ['LOW' => array_sum(array_slice($hist, 0, $lowMax + 1)), 'MEDIUM' => array_sum(array_slice($hist, $lowMax + 1, $mediumMax - $lowMax)), 'HIGH' => array_sum(array_slice($hist, $mediumMax + 1))])
            @php($all = max(1, array_sum($bands)))
            <div class="bandrow">
                <div class="band low"><b>{{ $bands['LOW'] }}</b><span>{{ __('Low') }} &middot; {{ $pct($bands['LOW'], $all) }}%</span></div>
                <div class="band medium"><b>{{ $bands['MEDIUM'] }}</b><span>{{ __('Medium') }} &middot; {{ $pct($bands['MEDIUM'], $all) }}%</span></div>
                <div class="band high"><b>{{ $bands['HIGH'] }}</b><span>{{ __('High') }} &middot; {{ $pct($bands['HIGH'], $all) }}%</span></div>
            </div>
            <svg viewBox="0 0 560 170" width="100%" role="img" aria-label="{{ __('Score distribution') }}">
                @foreach ([4, 2] as $frac)
                    @php($gy = 130 - 110 * ($hmax / $frac) / $hmax)
                    <line x1="30" x2="555" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#EEF1F4"/>
                @endforeach
                <line x1="30" x2="555" y1="130" y2="130" stroke="#CBD3DD"/>
                <text x="24" y="24" font-size="10" text-anchor="end" fill="#6B7785">{{ $hmax }}</text>
                <text x="24" y="133" font-size="10" text-anchor="end" fill="#6B7785">0</text>
                @foreach ($hist as $score => $count)
                    @php($bh = $count / $hmax * 110)
                    @php($x = 34 + $score * 25)
                    <rect x="{{ $x }}" y="{{ 130 - $bh }}" width="19" height="{{ max(0, $bh) }}" rx="3" fill="{{ $score <= $lowMax ? '#3E9B66' : ($score <= $mediumMax ? '#D99A1E' : '#C9483F') }}"><title>{{ __('Score') }} {{ $score }}: {{ $count }}</title></rect>
                    @if ($count > 0)<text x="{{ $x + 9.5 }}" y="{{ 125 - $bh }}" font-size="10" font-weight="bold" text-anchor="middle" fill="#1f2a37">{{ $count }}</text>@endif
                    <text x="{{ $x + 9.5 }}" y="146" font-size="10" text-anchor="middle" fill="#6B7785">{{ $score }}</text>
                @endforeach
                <text x="292" y="165" font-size="10.5" text-anchor="middle" fill="#6B7785">{{ __('M-CHAT-R score (number of at-risk answers)') }}</text>
            </svg>
        </div>

        {{-- 3. Follow-up coverage --}}
        <div class="card report-sec" style="margin:0">
            <h2><span class="secno">3</span>{{ __('Follow-up coverage') }}</h2>
            <p class="muted small">{{ __('Children whose latest result is medium or high risk.') }}</p>
            <div class="cover">
                <div class="cover-bar"><span style="width:{{ $covPct }}%"></span></div>
                <div class="row small" style="margin-top:6px"><span><b>{{ $cov['withTherapist'] }}</b> {{ __('with a therapist') }}</span><span><b>{{ $cov['atRisk'] - $cov['withTherapist'] }}</b> {{ __('without') }}</span></div>
            </div>
            <table class="mini">
                <tr><td>{{ __('Automatic reminders sent') }}</td><td class="num"><b>{{ $overview['remindersSent'] }}</b></td></tr>
                <tr><td>{{ __('NGO follow-ups sent') }}</td><td class="num"><b>{{ $overview['followUpsSent'] }}</b></td></tr>
                <tr><td>{{ __('Children screened more than once') }}</td><td class="num"><b>{{ $overview['rescreenedChildren'] }}</b></td></tr>
                <tr><td>{{ __('Active therapists') }}</td><td class="num"><b>{{ $overview['activeTherapists'] }}</b></td></tr>
            </table>
            @if ($cov['atRisk'] - $cov['withTherapist'] > 0)
                <a class="btn sm block" style="margin-top:12px" href="{{ route('ngo.children.index', ['risk' => 'AT_RISK', 'therapist' => 'none', 'sort' => 'risk']) }}">{{ __('Assign therapists') }} &rarr;</a>
            @endif
        </div>
    </div>

    {{-- 4. Therapist caseload --}}
    <div class="card report-sec">
        <div class="row"><h2 style="margin:0"><span class="secno">4</span>{{ __('Therapist caseload') }}</h2><a class="small" href="{{ route('ngo.therapists.index') }}">{{ __('Manage therapists') }} &rarr;</a></div>
        @if (empty($detailed['therapists']))
            <p class="muted small" style="margin-top:10px">{{ __('No therapists yet.') }}</p>
        @else
            <table class="rtable" style="margin-top:8px">
                <thead><tr><th>{{ __('Therapist') }}</th><th>{{ __('Specialisation') }}</th><th class="num">{{ __('High') }}</th><th class="num">{{ __('Medium') }}</th><th style="width:26%">{{ __('Caseload') }}</th></tr></thead>
                <tbody>
                @foreach ($detailed['therapists'] as $t)
                    <tr><td><b>{{ $t['name'] }}</b>@unless ($t['active']) <span class="pill no">{{ __('Inactive') }}</span>@endunless</td><td class="muted">{{ __($t['specialisation']) }}</td>
                        <td class="num">{{ $t['HIGH'] }}</td><td class="num">{{ $t['MEDIUM'] }}</td>
                        <td><div style="display:flex;align-items:center;gap:8px"><div class="meter" style="flex:1"><span class="{{ $t['cases'] >= $t['max'] ? 'full' : '' }}" style="width:{{ $t['max'] ? min(100, round($t['cases'] * 100 / $t['max'])) : 0 }}%"></span></div><span class="small" style="white-space:nowrap">{{ $t['cases'] }} / {{ $t['max'] }}</span></div></td></tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endif
