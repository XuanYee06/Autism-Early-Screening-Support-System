{{-- View Layer: AnalyticsView (P004, Figures 6.2.4.4–6.2.4.5)
     Organised as the three report types of output design: Summary, Exception and Detailed.
     Visual priority: (1) children who need action – largest; (2) latest risk of screened children;
     (3) supporting figures – small; then the report table with totals. --}}
@extends('layouts.app')
@section('title', __('Statistics & Reports'))

@section('content')
@php($tab = $tab ?? 'summary')
@php($labels = ['LOW' => __('Low risk'), 'MEDIUM' => __('Medium risk'), 'HIGH' => __('High risk')])
@php($pdfPeriod = ['summary' => ($group ?? 'month') === 'week' ? 'weekly' : (($group ?? 'month') === 'month' ? 'monthly' : 'summary'), 'exception' => 'exception', 'detailed' => 'detailed'][$tab])
<div class="page-head">
    <div>
        <h1>{{ __('Statistics & Reports') }}</h1>
        <p class="sub">{{ __('M-CHAT-R screening analytics as of :date. Export everything to Excel, or download the report you are viewing as a PDF.', ['date' => now()->format('d M Y, h:i A')]) }}</p>
    </div>
    <div class="actions">
        <a class="btn sec" href="{{ route('ngo.export') }}">{{ __('Export all to Excel') }}</a>
        <a class="btn" href="{{ route('ngo.report', array_merge(['period' => $pdfPeriod], $tab === 'detailed' ? request()->only(['from', 'to', 'risk']) : [])) }}">{{ __('Download this report (PDF)') }}</a>
    </div>
</div>

<nav class="report-tabs" aria-label="{{ __('Report type') }}">
    @foreach (\App\Http\Controllers\AnalyticsController::TABS as $k => $v)
        <a href="{{ route('ngo.statistics', $k === 'summary' ? [] : ['tab' => $k]) }}" class="{{ $tab === $k ? 'on' : '' }}">
            <b>{{ __($v) }} @if ($k === 'exception' && ($exceptionCounts['total'] ?? 0) > 0)<span class="count red">{{ $exceptionCounts['total'] }}</span>@endif</b>
            <small>{{ __(\App\Http\Controllers\AnalyticsController::TAB_PURPOSE[$k]) }}</small>
        </a>
    @endforeach
</nav>

@if ($error)
    <div class="alert e" role="alert">{{ $error }}</div>
@else

{{-- ===================== PRIORITY 1: children who need action (largest) ===================== --}}
@if ($tab !== 'detailed')
    @php($ex = $exceptionCounts)
    <div class="hero-alert {{ $ex['total'] === 0 ? 'ok' : '' }}">
        <div class="hero-num">{{ $ex['total'] }}</div>
        <div class="hero-text">
            <h2>{{ $ex['total'] === 0 ? __('No child needs action right now') : __('children need action now') }}</h2>
            <div class="hero-chips">
                @foreach (\App\DataAccess\ReportDA::EXCEPTIONS as $code => [$label])
                    <span class="{{ $ex[$code] > 0 ? 'on' : '' }}"><b>{{ $ex[$code] }}</b> {{ __($label) }}</span>
                @endforeach
            </div>
        </div>
        @if ($tab === 'summary' && $ex['total'] > 0)
            <a class="btn hero-btn" href="{{ route('ngo.statistics', ['tab' => 'exception']) }}">{{ __('Open exception report') }} &rarr;</a>
        @endif
    </div>
@endif

@if ($tab === 'summary')
    @if ($report['totalResults'] === 0)
        <div class="card"><p class="sub" style="margin:0">{{ __(\App\Http\Controllers\AnalyticsController::NO_RECORDS) }}</p></div>
    @endif

    {{-- ===================== PRIORITY 2: latest risk of screened children (large) ===================== --}}
    @php($screened = max(1, $overview['childrenScreened']))
    <div class="risk-cards">
        @foreach (['HIGH' => 'red', 'MEDIUM' => 'amber', 'LOW' => 'green'] as $level => $c)
            <a class="risk-card {{ $c }}" href="{{ route('ngo.children.index', ['risk' => $level, 'sort' => 'risk']) }}">
                <b>{{ $overview['latestByRisk'][$level] }}</b>
                <span>{{ __('Children at :risk', ['risk' => mb_strtolower($labels[$level])]) }}</span>
                <small>{{ round(100 * $overview['latestByRisk'][$level] / $screened) }}% {{ __('of screened children') }}</small>
            </a>
        @endforeach
    </div>

    {{-- ===================== PRIORITY 3: supporting figures (small) ===================== --}}
    <div class="stat-strip">
        <div><b>{{ $overview['registeredChildren'] }}</b><span>{{ __('Children registered') }}</span></div>
        <div><b>{{ $overview['childrenScreened'] }}</b><span>{{ __('Children screened') }}</span></div>
        <div><b>{{ $overview['totalScreenings'] }}</b><span>{{ __('Screenings done') }}</span></div>
        <div><b>{{ $overview['averageScore'] ?? '–' }}</b><span>{{ __('Average score') }}</span></div>
        <div><b>{{ $overview['thisWeek'] }} / {{ $overview['thisMonth'] }}</b><span>{{ __('This week / month') }}</span></div>
        <div><b>{{ $overview['atRiskWithTherapist'] }} / {{ $overview['atRiskChildren'] }}</b><span>{{ __('At-risk with a therapist') }}</span></div>
        <div><b>{{ $overview['activeTherapists'] }}</b><span>{{ __('Active therapists') }}</span></div>
        <div><b>{{ $overview['followUpsSent'] }}</b><span>{{ __('NGO follow-ups sent') }}</span></div>
    </div>

    {{-- ===================== SUMMARY REPORT: one line per group, totals line ===================== --}}
    @php($sum = $summary)
    <div class="card report-sec">
        <div class="row">
            <div>
                <h2 style="margin:0">{{ __('Summary by :group', ['group' => mb_strtolower(__($sum['label']))]) }}</h2>
                <p class="muted small" style="margin:2px 0 0">{{ __($sum['basis']) }}</p>
            </div>
            <nav class="seg-tabs">
                @foreach (\App\DataAccess\ReportDA::SUMMARY_GROUPS as $k => $v)
                    <a href="{{ route('ngo.statistics', ['group' => $k]) }}" class="{{ $sum['by'] === $k ? 'on' : '' }}">{{ __($v) }}</a>
                @endforeach
            </nav>
        </div>
        @if (! empty($sum['series']))
            @include('ngo.partials.bar-chart', ['series' => $sum['series']])
        @endif
        @if (empty($sum['rows']))
            <div class="empty">{{ __('No screening results yet.') }}</div>
        @else
            <table class="rtable">
                <thead><tr><th>{{ __($sum['label']) }}</th><th class="num">{{ __('Screenings') }}</th><th class="num">{{ __('Children') }}</th><th class="num">{{ __('High') }}</th><th class="num">{{ __('Medium') }}</th><th class="num">{{ __('Low') }}</th><th class="num">{{ __('At risk') }}</th><th class="num">{{ __('Avg score') }}</th><th style="width:20%">{{ __('Share') }}</th></tr></thead>
                <tbody>
                @foreach ($sum['rows'] as $r)
                    @php($base = in_array($sum['by'], ['week', 'month']) ? $r['screenings'] : $r['children'])
                    <tr class="{{ $base === 0 ? 'muted' : '' }}">
                        <td><b>{{ __($r['group']) }}</b></td>
                        <td class="num">{{ $r['screenings'] }}</td><td class="num">{{ $r['children'] }}</td>
                        <td class="num">{{ $r['HIGH'] }}</td><td class="num">{{ $r['MEDIUM'] }}</td><td class="num">{{ $r['LOW'] }}</td>
                        <td class="num"><b>{{ $base ? $r['atRiskPct'] . '%' : '–' }}</b></td>
                        <td class="num">{{ $r['average'] ?? '–' }}</td>
                        <td>@if ($base)<div class="stack"><span class="high" style="width:{{ 100 * $r['HIGH'] / $base }}%"></span><span class="medium" style="width:{{ 100 * $r['MEDIUM'] / $base }}%"></span><span class="low" style="width:{{ 100 * $r['LOW'] / $base }}%"></span></div>@endif</td>
                    </tr>
                @endforeach
                </tbody>
                @php($t = $sum['totals'])
                <tfoot><tr><td>{{ __('TOTAL') }}</td><td class="num">{{ $t['screenings'] }}</td><td class="num">{{ $t['children'] }}</td><td class="num">{{ $t['HIGH'] }}</td><td class="num">{{ $t['MEDIUM'] }}</td><td class="num">{{ $t['LOW'] }}</td><td class="num">{{ $t['atRiskPct'] }}%</td><td class="num">{{ $t['average'] ?? '–' }}</td><td></td></tr></tfoot>
            </table>
            <div class="legend"><span><i class="high"></i>{{ __('High') }}</span><span><i class="medium"></i>{{ __('Medium') }}</span><span><i class="low"></i>{{ __('Low') }}</span></div>
        @endif
    </div>

    {{-- Lower priority: distributions --}}
    @php([$lowMax, $mediumMax] = \App\Models\ScreeningTest::cutOffs())
    <div class="grid-2" style="margin-top:14px">
        <div class="card" style="margin:0">
            <h2 style="color:var(--brand)">{{ __('Risk distribution') }}</h2>
            <p class="muted small">{{ __('All :n screening results (including repeat screenings).', ['n' => $report['totalResults']]) }}</p>
            @foreach (['HIGH' => 'High risk', 'MEDIUM' => 'Medium risk', 'LOW' => 'Low risk'] as $level => $label)
                @php($d = $report['distribution'][$level])
                <div class="bar-row">
                    <span class="bar-label">{{ __($label) }}</span>
                    <span class="bar"><span class="fill {{ strtolower($level) }}" style="width:{{ $d['percent'] }}%"></span></span>
                    <span class="bar-val"><b>{{ $d['count'] }}</b> ({{ $d['percent'] }}%)</span>
                </div>
            @endforeach
        </div>
        <div class="card" style="margin:0">
            <h2>{{ __('Score distribution') }}</h2>
            @php($hist = $detailed['histogram'] ?? array_fill(0, 21, 0))
            @php($hmax = max(1, max($hist)))
            <svg viewBox="0 0 540 120" width="100%" role="img" aria-label="{{ __('Score distribution') }}">
                @foreach ($hist as $score => $count)
                    @php($bh = $count / $hmax * 80)
                    @php($x = 10 + $score * 25.5)
                    <rect x="{{ $x }}" y="{{ 92 - $bh }}" width="19" height="{{ max(0, $bh) }}" rx="3" fill="{{ $score <= $lowMax ? '#3E9B66' : ($score <= $mediumMax ? '#D99A1E' : '#C9483F') }}"><title>{{ __('Score') }} {{ $score }}: {{ $count }}</title></rect>
                    @if ($count > 0)<text x="{{ $x + 9.5 }}" y="{{ 88 - $bh }}" font-size="10" font-weight="bold" text-anchor="middle" fill="#1f2a37">{{ $count }}</text>@endif
                    <text x="{{ $x + 9.5 }}" y="106" font-size="9.5" text-anchor="middle" fill="#6B7785">{{ $score }}</text>
                @endforeach
            </svg>
            <p class="muted small" style="margin:0">{{ __('Number of screenings at each score (0–20). Green = low, amber = medium, red = high.') }}</p>
        </div>
    </div>

@elseif ($tab === 'exception')
    {{-- ===================== EXCEPTION REPORT: grouped by reason (control break) ===================== --}}
    @foreach ($exceptions as $code => $g)
        <div class="card report-sec ex-group ex-{{ strtolower($code) }}">
            <div class="row">
                <div>
                    <h2 style="margin:0">{{ __($g['label']) }} <span class="count {{ count($g['rows']) ? 'red' : '' }}">{{ count($g['rows']) }}</span></h2>
                    <p class="muted small" style="margin:2px 0 0"><b>{{ __('Action') }}:</b> {{ __($g['action']) }}</p>
                </div>
            </div>
            @if (empty($g['rows']))
                <p class="muted small" style="margin-top:10px">{{ __('No children in this group.') }}</p>
            @else
                <table class="rtable">
                    <thead><tr><th>{{ __('Child') }}</th><th class="num">{{ __('Age') }}</th><th>{{ __('Parent') }}</th><th>{{ __('Latest result') }}</th><th>{{ __('Details') }}</th><th>{{ __('Therapist') }}</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($g['rows'] as $r)
                        <tr data-href="{{ route('ngo.children.show', $r->child->childID) }}">
                            <td><a href="{{ route('ngo.children.show', $r->child->childID) }}"><b>{{ $r->child->Cname }}</b></a></td>
                            <td class="num">{{ $r->ageInMonths }} {{ __('m') }}</td>
                            <td>{{ $r->parent?->Pname }}<div class="hint">{{ $r->parent?->parentCode }} &middot; {{ $r->parent?->phoneNo }}</div></td>
                            <td>@if ($r->latestRisk)<span class="badge risk-{{ strtolower($r->latestRisk) }}">{{ $labels[$r->latestRisk] }}</span> <b>{{ $r->latestScore }}</b>@else<span class="muted small">{{ __('Not screened') }}</span>@endif</td>
                            <td class="small">{{ $r->detail }}</td>
                            <td>{{ $r->therapist?->fullName ?? '–' }}</td>
                            <td style="text-align:right;white-space:nowrap">
                                @if ($code === 'NOT_SCREENED')
                                    <a class="btn sm" href="{{ route('ngo.notifications.create', ['parentID' => $r->child->parentID, 'childID' => $r->child->childID]) }}">{{ __('Remind parent') }}</a>
                                @else
                                    <a class="btn sm" href="{{ route('ngo.children.show', $r->child->childID) }}">{{ in_array($code, ['HIGH_NO_THERAPIST', 'MEDIUM_NO_THERAPIST']) ? __('Assign / follow up') : __('Open record') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr><td colspan="7">{{ __('Subtotal: :n children', ['n' => count($g['rows'])]) }}</td></tr></tfoot>
                </table>
            @endif
        </div>
    @endforeach
    <div class="report-footer">{{ __('Grand total: :n children need action', ['n' => $exceptionCounts['total']]) }} &middot; {{ __('Report generated :date', ['date' => now()->format('d M Y, h:i A')]) }}</div>

@else
    {{-- ===================== DETAILED REPORT: every screening record, grouped by month ===================== --}}
    @php($tot = $records['totals'])
    <form method="GET" class="card filters" style="grid-template-columns:1fr 1fr 1fr auto auto;margin-top:0" data-autosubmit>
        <input type="hidden" name="tab" value="detailed">
        <div><label for="from">{{ __('From') }}</label><input type="date" id="from" name="from" value="{{ request('from') }}" onchange="this.form.submit()"></div>
        <div><label for="to">{{ __('To') }}</label><input type="date" id="to" name="to" value="{{ request('to') }}" onchange="this.form.submit()"></div>
        <div><label for="risk">{{ __('Risk') }}</label><select id="risk" name="risk"><option value="">{{ __('All') }}</option>@foreach ($labels as $k => $v)<option value="{{ $k }}" @selected(request('risk') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><button class="btn sm sec" type="submit">{{ __('Apply') }}</button></div>
        <div><a class="btn sm ghost" href="{{ route('ngo.statistics', ['tab' => 'detailed']) }}">{{ __('Clear') }}</a></div>
    </form>

    <div class="stat-strip">
        <div><b>{{ $tot['screenings'] }}</b><span>{{ __('Screening records') }}</span></div>
        <div><b>{{ $tot['children'] }}</b><span>{{ __('Children') }}</span></div>
        <div><b>{{ $tot['average'] ?? '–' }}</b><span>{{ __('Average score') }}</span></div>
        <div class="red"><b>{{ $tot['HIGH'] }}</b><span>{{ __('High risk') }}</span></div>
        <div class="amber"><b>{{ $tot['MEDIUM'] }}</b><span>{{ __('Medium risk') }}</span></div>
        <div class="green"><b>{{ $tot['LOW'] }}</b><span>{{ __('Low risk') }}</span></div>
    </div>

    <div class="card report-sec" style="padding:0;overflow:auto">
        @if (empty($records['groups']))
            <div class="empty">{{ __('No screening records for this selection.') }}</div>
        @else
            <table class="rtable detail-table" style="margin:0">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Child') }}</th><th>{{ __('Parent ID') }}</th><th class="num">{{ __('Age') }}</th><th>{{ __('Gender') }}</th><th>{{ __('State') }}</th><th class="num">{{ __('Score') }}</th><th>{{ __('Risk') }}</th><th>{{ __('Therapist') }}</th><th></th></tr></thead>
                @foreach ($records['groups'] as $g)
                    <tbody>
                        <tr class="group-head"><td colspan="10">{{ $g['label'] }}</td></tr>
                        @foreach ($g['rows'] as $t)
                            @php($risk = $t->result?->riskLevel ?? $t->riskLevel)
                            <tr>
                                <td>{{ $t->dateTaken->format('d M Y') }}</td>
                                <td><a href="{{ route('ngo.children.show', $t->childID) }}">{{ $t->child?->Cname }}</a></td>
                                <td class="muted">{{ $t->child?->parent?->parentCode }}</td>
                                <td class="num">{{ $t->childAgeInMonths }}</td>
                                <td>{{ __($t->childGender) }}</td>
                                <td>{{ $t->child?->state ?: '–' }}</td>
                                <td class="num"><b>{{ $t->totalScore }}</b></td>
                                <td><span class="badge risk-{{ strtolower($risk) }}">{{ $labels[$risk] }}</span></td>
                                <td class="small">{{ $t->child?->currentAssignment?->therapist?->fullName ?? '–' }}</td>
                                <td style="text-align:right"><a class="small" href="{{ route('ngo.children.test', [$t->childID, $t->testID]) }}">{{ __('PDF') }}</a></td>
                            </tr>
                        @endforeach
                        @php($f = $g['footer'])
                        <tr class="group-foot"><td colspan="6">{{ __(':month subtotal', ['month' => $g['label']]) }}: {{ $f['screenings'] }} {{ __('screenings') }}, {{ $f['children'] }} {{ __('children') }}</td>
                            <td class="num">{{ $f['average'] ?? '–' }}</td><td colspan="3">{{ __('High') }} {{ $f['HIGH'] }} &middot; {{ __('Medium') }} {{ $f['MEDIUM'] }} &middot; {{ __('Low') }} {{ $f['LOW'] }}</td></tr>
                    </tbody>
                @endforeach
                <tfoot><tr><td colspan="6">{{ __('GRAND TOTAL') }}: {{ $tot['screenings'] }} {{ __('screenings') }}, {{ $tot['children'] }} {{ __('children') }}</td>
                    <td class="num">{{ $tot['average'] ?? '–' }}</td><td colspan="3">{{ __('High') }} {{ $tot['HIGH'] }} &middot; {{ __('Medium') }} {{ $tot['MEDIUM'] }} &middot; {{ __('Low') }} {{ $tot['LOW'] }}</td></tr></tfoot>
            </table>
        @endif
    </div>
    <p class="muted small">{{ __('Average = average score of the screenings in the group.') }}</p>
@endif
@endif
@endsection
