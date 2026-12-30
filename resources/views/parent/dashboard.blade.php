{{-- View Layer: ParentDashboardPage (UC01 postcondition, Figures 6.2.1.6 and 6.2.1.11) --}}
@extends('layouts.app')
@section('title', __('Parent Dashboard'))

@section('content')
<h1>{{ __('Welcome, :v1', ['v1' => $authUser->Pname]) }}</h1>
<p class="sub">{{ __('Your children and what you can do next.') }}</p>

@php($recentTests = $recentTests ?? collect())
@php($eligibleCount = $children->filter(fn ($c) => $c->isEligibleForScreening())->count())
@php($rlabels = ['LOW' => __('Low risk'), 'MEDIUM' => __('Medium risk'), 'HIGH' => __('High risk')])
<div class="kpis">
    <a class="kpi" href="{{ route('children.index') }}" style="text-decoration:none;color:inherit"><i><svg viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg></i><b>{{ $children->count() }}</b><span>{{ __('Children registered') }}</span></a>
    <a class="kpi green" href="{{ route('screening.index') }}" style="text-decoration:none;color:inherit"><i><svg viewBox="0 0 24 24"><path d="M9 11l3 3 8-8"/></svg></i><b>{{ $eligibleCount }}</b><span>{{ __('Eligible for screening now') }}</span></a>
    <a class="kpi" href="{{ route('reports.index') }}" style="text-decoration:none;color:inherit"><i><svg viewBox="0 0 24 24"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/></svg></i><b>{{ $recentTests->count() }}</b><span>{{ __('Recent reports') }}</span></a>
    <a class="kpi {{ ($unreadCount ?? 0) > 0 ? 'red' : '' }}" href="{{ route('notifications.index') }}" style="text-decoration:none;color:inherit"><i><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg></i><b>{{ $unreadCount ?? 0 }}</b><span>{{ __('Unread notifications') }}</span></a>
</div>

@if (($unreadCount ?? 0) > 0)
    {{-- P004 notification banner (Section 6.1) --}}
    <div class="banner" role="status">
        <span>{{ __('You have') }} <b>{{ $unreadCount }}</b> {{ __('new screening :v1', ['v1' => $unreadCount === 1 ? 'reminder' : 'reminders']) }}.</span>
        <a class="btn sm" href="{{ route('notifications.index') }}">{{ __('View') }}</a>
    </div>
@endif

@php($overview = $overview ?? collect())
{{-- Most urgent child first: high risk, medium, low, then not screened yet. --}}
@php($overview = $overview->sortBy(fn ($c) => sprintf('%d|%s', ['HIGH' => 0, 'MEDIUM' => 1, 'LOW' => 2][$c->screeningTests->first()?->result?->riskLevel ?? $c->screeningTests->first()?->riskLevel ?? ''] ?? 3, mb_strtolower($c->CFName)))->values())
@if ($overview->isNotEmpty())
    @php($oneLiner = ['LOW' => __('Few signs linked to autism. Keep watching your child\'s development.'), 'MEDIUM' => __('Some signs need a closer look. Please see a healthcare professional.'), 'HIGH' => __('Many signs linked to autism. Please arrange a professional assessment soon.')])
    <div class="child-overview" data-tabs>
        @if ($overview->count() > 1)
            <nav class="child-tabs" role="tablist" aria-label="{{ __('Choose a child') }}">
                @foreach ($overview as $i => $c)
                    @php($lr = $c->screeningTests->first()?->result?->riskLevel ?? $c->screeningTests->first()?->riskLevel)
                    <button type="button" role="tab" class="{{ $i === 0 ? 'on' : '' }}" data-tab="child-{{ $c->childID }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}">
                        <span class="avatar" style="width:28px;height:28px;flex-basis:28px;font-size:12px">{{ mb_strtoupper(mb_substr($c->CFName, 0, 1)) }}</span>
                        <span><b>{{ $c->CFName }}</b><small>{{ $lr ? $rlabels[$lr] : __('Not screened') }}</small></span>
                        @if ($lr)<i class="rdot {{ strtolower($lr) }}"></i>@endif
                    </button>
                @endforeach
            </nav>
        @endif

        @foreach ($overview as $i => $c)
            @php($tests = $c->screeningTests)
            @php($latest = $tests->first())
            @php($prev = $tests->get(1))
            @php($lr = $latest?->result?->riskLevel ?? $latest?->riskLevel)
            @php($therapist = $c->currentAssignment?->therapist)
            <section class="child-panel" id="child-{{ $c->childID }}" @if ($i > 0 && $overview->count() > 1) hidden @endif>
                <div class="grid-3">
                    <div class="card" style="margin:0">
                        <div class="row">
                            <h2 style="margin:0">{{ __('Latest screening result') }} &middot; {{ $c->Cname }}</h2>
                            @if ($latest)<span class="muted small">{{ $latest->dateTaken->format('d M Y') }} &middot; {{ $latest->dateTaken->diffForHumans() }}</span>@endif
                        </div>
                        @if ($latest)
                            <div class="latest-result risk-border-{{ strtolower($lr) }}">
                                <div class="lr-score"><span class="score">{{ $latest->totalScore }}</span><span class="muted">/ {{ $latest->getQuestionCount() ?: 20 }}</span></div>
                                <div style="flex:1;min-width:200px">
                                    <span class="badge risk-{{ strtolower($lr) }}">{{ $rlabels[$lr] }}</span>
                                    <p style="margin:6px 0 0">{{ $oneLiner[$lr] }}</p>
                                    @if ($prev)
                                        @php($d = $latest->totalScore - $prev->totalScore)
                                        <p class="small" style="margin-top:6px;color:{{ $d < 0 ? '#1F7A4A' : ($d > 0 ? '#B8322A' : '#6B7785') }}">
                                            {{ $d < 0 ? '↓' : ($d > 0 ? '↑' : '=') }} {{ __('Previous score :score on :date', ['score' => $prev->totalScore, 'date' => $prev->dateTaken->format('d M Y')]) }}
                                            ({{ $d > 0 ? '+' : '' }}{{ $d }})
                                        </p>
                                    @endif
                                </div>
                            </div>
                            <div class="actions" style="margin-top:12px">
                                <a class="btn sm" href="{{ route('reports.show', $latest->testID) }}">{{ __('View full report') }}</a>
                                <a class="btn sm sec" href="{{ route('reports.download', $latest->testID) }}">{{ __('Download PDF') }}</a>
                                @if ($prev)<a class="btn sm ghost" href="{{ route('reports.compare', ['child' => $c->childID]) }}">{{ __('Compare with previous') }}</a>@endif
                                <a class="btn sm ghost" href="{{ route('reports.child', $c->childID) }}">{{ __('All records (PDF)') }}</a>
                                <a class="btn sm ghost" href="{{ route('reports.child', ['childID' => $c->childID, 'format' => 'xlsx']) }}">{{ __('All records (Excel)') }}</a>
                            </div>
                            @if ($tests->count() > 1)
                                <h3 style="margin-top:16px">{{ __('Score over time') }}</h3>
                                @include('partials.score-chart', ['tests' => $tests, 'height' => 90])
                            @endif
                        @else
                            <div class="empty" style="padding:22px 6px">
                                <p><b>{{ __(':name has not been screened yet.', ['name' => $c->CFName]) }}</b></p>
                                <p class="small">{{ __('The M-CHAT-R takes about 5 minutes: 20 yes/no questions about your child\'s everyday behaviour.') }}</p>
                            </div>
                        @endif
                    </div>

                    <div>
                        <div class="card" style="margin:0">
                            <h2>{{ __('Screening eligibility') }}</h2>
                            @include('children.partials.eligibility', ['child' => $c])
                            @if ($c->isEligibleForScreening())
                                <a class="btn sm block" style="margin-top:12px" href="{{ route('screening.start', $c->childID) }}">{{ $latest ? __('Screen again') : __('Start screening') }}</a>
                            @endif
                        </div>
                        <div class="card">
                            <h2>{{ __('Assigned therapist') }}</h2>
                            @if ($therapist)
                                <div style="display:flex;gap:10px;align-items:center">
                                    <div class="avatar" style="background:#1F7A4A">{{ mb_strtoupper(mb_substr($therapist->fullName, 0, 1)) }}</div>
                                    <div><b>{{ $therapist->fullName }}</b><div class="muted small">{{ __($therapist->specialisation) }}</div></div>
                                </div>
                                <table class="small" style="margin-top:8px">
                                    @if ($therapist->phoneNo)<tr><td class="muted">{{ __('Tel.') }}</td><td>{{ $therapist->phoneNo }}</td></tr>@endif
                                    @if ($therapist->email)<tr><td class="muted">{{ __('Email') }}</td><td style="word-break:break-all">{{ $therapist->email }}</td></tr>@endif
                                    @if ($therapist->centre)<tr><td class="muted">{{ __('Centre') }}</td><td>{{ $therapist->centre }}</td></tr>@endif
                                    @if ($c->currentAssignment?->assignedAt)<tr><td class="muted">{{ __('Since') }}</td><td>{{ \Illuminate\Support\Carbon::parse($c->currentAssignment->assignedAt)->format('d M Y') }}</td></tr>@endif
                                </table>
                                <div class="actions" style="margin-top:8px">
                                    @if ($therapist->phoneNo)<a class="btn sm" href="tel:{{ preg_replace('/[^0-9+]/', '', $therapist->phoneNo) }}">{{ __('Call') }}</a>@endif
                                    @if ($therapist->email)<a class="btn sm sec" href="mailto:{{ $therapist->email }}">{{ __('Email') }}</a>@endif
                                </div>
                            @else
                                <p class="muted small">{{ __('No therapist is assigned to :name. If the screening shows a medium or high risk, the NGO can connect you with one.', ['name' => $c->CFName]) }}</p>
                            @endif
                        </div>
                        <div class="card">
                            <h2>{{ __('Quick links') }}</h2>
                            <div class="actions">
                                <a class="btn sm sec" href="{{ route('communication.board', $c->childID) }}">{{ __('AAC board') }}</a>
                                <a class="btn sm sec" href="{{ route('children.show', $c->childID) }}">{{ __('Profile') }}</a>
                                <a class="btn sm sec" href="{{ route('reports.index', ['child' => $c->childID]) }}">{{ __('Reports') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endforeach
    </div>
@endif

<div class="card">
    <div class="row">
        <h2>{{ __('My children') }}</h2>
        <a class="btn" href="{{ route('children.create') }}">{{ __('+ Add child profile') }}</a>
    </div>

    @if ($children->isEmpty())
        <p class="sub" style="margin-top:12px">{{ __('You have not added a child yet. Add a profile before starting the M-CHAT-R screening.') }}</p>
    @else
        <table style="margin-top:12px">
            <thead><tr><th>{{ __('Child') }}</th><th>{{ __('Age') }}</th><th>{{ __('Screening') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($children as $child)
                <tr>
                    <td><b>{{ $child->Cname }}</b></td>
                    <td>{{ __(':v1 months', ['v1' => $child->getAgeInMonths()]) }}</td>
                    <td>@include('children.partials.eligibility', ['child' => $child, 'compact' => true])</td>
                    <td style="text-align:right;white-space:nowrap">
                        <a href="{{ route('children.show', $child->childID) }}">{{ __('View profile') }}</a>
                        &nbsp;&middot;&nbsp; <a href="{{ route('screening.start', $child->childID) }}">{{ __('M-CHAT-R test') }}</a>
                        &nbsp;&middot;&nbsp; <a href="{{ route('communication.board', $child->childID) }}">{{ __('AAC board') }}</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
    <p class="disc">{{ __('M-CHAT-R results are early screening information only and are not a medical diagnosis.') }}</p>
</div>

@if ($recentTests->isNotEmpty())
    <div class="card">
        <div class="row"><h2 style="margin:0">{{ __('Recent reports') }}</h2><a class="small" href="{{ route('reports.index') }}">{{ __('All reports') }} &rarr;</a></div>
        <table style="margin-top:8px">
            @foreach ($recentTests as $t)
                @php($risk = $t->result?->riskLevel ?? $t->riskLevel)
                <tr data-href="{{ route('reports.show', $t->testID) }}">
                    <td><b>{{ $t->child?->Cname }}</b><div class="hint">{{ $t->dateTaken->format('d M Y') }}</div></td>
                    <td>{{ __('Score') }} <b>{{ $t->totalScore }}</b></td>
                    <td><span class="badge risk-{{ strtolower($risk) }}">{{ $rlabels[$risk] }}</span></td>
                    <td style="text-align:right"><a class="btn sm sec" href="{{ route('reports.download', $t->testID) }}">{{ __('Download PDF') }}</a></td>
                </tr>
            @endforeach
        </table>
    </div>
@endif
@endsection
