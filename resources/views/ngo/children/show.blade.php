{{-- NGO Admin Portal: one child's screening records, scores, therapist and follow-ups --}}
@extends('layouts.app')
@section('title', $child->Cname)

@section('content')
@php($labels = ['LOW' => __('Low risk'), 'MEDIUM' => __('Medium risk'), 'HIGH' => __('High risk')])
@php($tests = $child->screeningTests)
@php($latestRisk = $latest?->result?->riskLevel ?? $latest?->riskLevel)
<p><a href="{{ route('ngo.children.index') }}">&larr; {{ __('Children Records') }}</a></p>
<div class="page-head">
    <div>
        <h1>{{ $child->Cname }}</h1>
        <p class="sub">{{ $child->childIC }} &middot; {{ __($child->gender) }} &middot; {{ $child->getAgeInMonths() }} {{ __('months') }}
            &middot; @if ($child->isEligibleForScreening())<span class="pill ok">{{ __('Eligible for screening') }}</span>@else<span class="pill no">{{ __('Not eligible for screening') }}</span>@endif</p>
    </div>
    <div class="actions">
        <a class="btn sec" href="{{ route('ngo.children.record', $child->childID) }}">{{ __('Download record (PDF)') }}</a>
        <a class="btn" href="#follow-up">{{ __('Send follow-up') }}</a>
    </div>
</div>

<div class="kpis">
    <div class="kpi {{ $latestRisk ? ['LOW' => 'green', 'MEDIUM' => 'amber', 'HIGH' => 'red'][$latestRisk] : '' }}"><b>{{ $latestRisk ? $labels[$latestRisk] : '–' }}</b><span>{{ __('Latest risk') }}</span></div>
    <div class="kpi"><b>{{ $latest ? $latest->totalScore . ' / ' . ($latest->getQuestionCount() ?: 20) : '–' }}</b><span>{{ __('Latest score') }}</span></div>
    <div class="kpi"><b>{{ $tests->count() }}</b><span>{{ __('Screenings done') }}</span></div>
    <div class="kpi"><b style="font-size:18px;padding-top:6px">{{ $therapist?->fullName ?? __('None') }}</b><span>{{ __('Therapist') }}</span></div>
</div>

<div class="grid-3">
    <div>
        <div class="card" style="margin-top:0">
            <h2 id="history">{{ __('Screening records') }}</h2>
            @if ($tests->isEmpty())
                <div class="empty">{{ __('No screening has been done yet.') }}<div class="small">{{ $child->screeningEligibilityText() }}</div></div>
            @else
                @if ($tests->count() > 1)
                    @php($chron = $tests->reverse()->values())
                    @php($W = 560) @php($H = 110) @php($step = $W / max(1, $chron->count() - 1))
                    <svg viewBox="0 0 {{ $W + 30 }} {{ $H + 34 }}" width="100%" role="img" aria-label="{{ __('Score over time') }}" style="margin:4px 0 10px">
                        <rect x="20" y="{{ 10 + $H - $H * 2 / 20 }}" width="{{ $W }}" height="{{ $H * 2 / 20 }}" fill="#E3F4EA"/>
                        <rect x="20" y="{{ 10 + $H - $H * 7 / 20 }}" width="{{ $W }}" height="{{ $H * 5 / 20 }}" fill="#FFF1DB"/>
                        <rect x="20" y="10" width="{{ $W }}" height="{{ $H - $H * 7 / 20 }}" fill="#FDE3E1"/>
                        <polyline fill="none" stroke="#1E4E9C" stroke-width="2.5" points="@foreach ($chron as $i => $t){{ 20 + $i * $step }},{{ 10 + $H - $H * min(20, $t->totalScore) / 20 }} @endforeach"/>
                        @foreach ($chron as $i => $t)
                            <circle cx="{{ 20 + $i * $step }}" cy="{{ 10 + $H - $H * min(20, $t->totalScore) / 20 }}" r="4" fill="#1E4E9C"><title>{{ $t->dateTaken->format('d M Y') }}: {{ $t->totalScore }}</title></circle>
                            <text x="{{ 20 + $i * $step }}" y="{{ $H + 28 }}" font-size="10" text-anchor="middle" fill="#6B7785">{{ $t->dateTaken->format('d/m/y') }}</text>
                        @endforeach
                    </svg>
                @endif
                <table>
                    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Age') }}</th><th>{{ __('Score') }}</th><th>{{ __('Risk') }}</th><th>{{ __('Reminders') }}</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($tests as $t)
                        @php($r = $t->result?->riskLevel ?? $t->riskLevel)
                        <tr><td>{{ $t->dateTaken->format('d M Y, h:i A') }}</td><td>{{ $t->childAgeInMonths }} {{ __('m') }}</td>
                            <td><b>{{ $t->totalScore }}</b> / {{ $t->getQuestionCount() ?: 20 }}</td>
                            <td><span class="badge risk-{{ strtolower($r) }}">{{ $labels[$r] }}</span></td><td>{{ (int) $t->result?->followUpCount }}</td>
                            <td style="text-align:right"><a class="btn sm sec" href="{{ route('ngo.children.test', [$child->childID, $t->testID]) }}">{{ __('PDF') }}</a></td></tr>
                    @endforeach
                    </tbody>
                </table>
                @foreach ($tests as $i => $t)
                    <details class="box" @if ($i === 0) open @endif>
                        <summary>{{ __('Answers') }} – {{ $t->dateTaken->format('d M Y') }} ({{ collect($t->answerRows())->where('isAtRisk', true)->count() }} {{ __('at risk') }})</summary>
                        <table style="margin-top:8px">
                            @foreach ($t->answerRows() as $row)
                                <tr @if ($row['isAtRisk']) style="background:#FFF6F5" @endif>
                                    <td style="width:36px">{{ $row['number'] }}</td><td>{{ $row['question'] }}</td>
                                    <td style="width:120px"><b>{{ $row['answer'] ?? '–' }}</b> @if ($row['isAtRisk'])<span class="badge risk-high" style="font-size:11px">{{ __('at risk') }}</span>@endif</td>
                                </tr>
                            @endforeach
                        </table>
                    </details>
                @endforeach
            @endif
        </div>

        <div class="card" id="follow-up">
            <h2>{{ __('Send follow-up to parent') }}</h2>
            <p class="muted small">{{ __('Remind the parent to screen again and to get further help. If you choose a therapist, the child is assigned to them and the parent sees the therapist\'s contact details.') }}</p>
            @if ($errors->has('message') || $errors->has('therapistID'))
                <div class="alert e">{{ $errors->first('message') ?: $errors->first('therapistID') }}</div>
            @endif
            <form method="POST" action="{{ route('ngo.children.followup', $child->childID) }}">
                @csrf
                <label for="message">{{ __('Message') }}</label>
                <textarea id="message" name="message" rows="4" maxlength="255" required>{{ old('message', $suggestedMessage) }}</textarea>
                <div class="hint"><span id="msgCount">0</span>/255</div>
                <label for="fu_therapist">{{ __('Connect with a therapist (optional)') }}</label>
                <select id="fu_therapist" name="therapistID">
                    <option value="">{{ $therapist ? __('Keep current therapist') . ' (' . $therapist->fullName . ')' : __('No therapist') }}</option>
                    @foreach ($therapists as $t)
                        <option value="{{ $t->therapistID }}">{{ $t->fullName }} – {{ $t->specialisation }} ({{ $t->activeCases }}/{{ $t->maxCaseload }})</option>
                    @endforeach
                </select>
                <button class="btn" type="submit" style="margin-top:14px">{{ __('Send follow-up') }}</button>
            </form>
            @if ($followUps->isNotEmpty())
                <h2 style="margin-top:20px;font-size:15px">{{ __('Follow-ups sent') }}</h2>
                <ul class="timeline" style="margin-top:8px">
                    @foreach ($followUps as $f)
                        <li><b>{{ $f->createdDate->format('d M Y, h:i A') }}</b> @if ($f->isRead)<span class="pill ok">{{ __('Read') }}</span>@else<span class="pill">{{ __('Unread') }}</span>@endif
                            <div class="small">{{ $f->message }}</div>@if ($f->therapist)<div class="hint">{{ __('Therapist') }}: {{ $f->therapist->fullName }}</div>@endif</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div>
        <div class="card" style="margin-top:0">
            <h2>{{ __('Therapist') }}</h2>
            @if ($therapist)
                <p><b><a href="{{ route('ngo.therapists.show', $therapist->therapistID) }}">{{ $therapist->fullName }}</a></b><br><span class="muted small">{{ $therapist->specialisation }}</span></p>
                <p class="small">@if ($therapist->phoneNo){{ $therapist->phoneNo }}<br>@endif @if ($therapist->email){{ $therapist->email }}<br>@endif <span class="muted">{{ __('Since') }} {{ $child->currentAssignment->assignedAt->format('d M Y') }}</span></p>
                <form method="POST" action="{{ route('ngo.children.unassign', $child->childID) }}" onsubmit="return confirm('{{ __('End this therapist assignment?') }}');">
                    @csrf @method('DELETE')
                    <button class="linkbtn danger" type="submit">{{ __('End assignment') }}</button>
                </form>
            @else
                <p class="muted small">{{ __('No therapist is tracking this child yet.') }}</p>
            @endif
            <form method="POST" action="{{ route('ngo.children.assign', $child->childID) }}" style="margin-top:10px">
                @csrf
                <label for="therapistID">{{ $therapist ? __('Move to another therapist') : __('Assign a therapist') }}</label>
                <select id="therapistID" name="therapistID" required>
                    <option value="">{{ __('Choose…') }}</option>
                    @foreach ($therapists as $t)
                        <option value="{{ $t->therapistID }}" @disabled($therapist && $therapist->therapistID === $t->therapistID)>{{ $t->fullName }} ({{ $t->activeCases }}/{{ $t->maxCaseload }})</option>
                    @endforeach
                </select>
                @error('therapistID')<div class="err">{{ $message }}</div>@enderror
                <input name="notes" placeholder="{{ __('Note (optional)') }}" maxlength="255" style="margin-top:8px">
                <button class="btn block" type="submit" style="margin-top:10px">{{ __('Assign') }}</button>
            </form>
            @if ($therapists->isEmpty())<p class="hint"><a href="{{ route('ngo.therapists.create') }}">{{ __('Add a therapist first') }}</a></p>@endif
            @if ($assignmentHistory->count() > 1)
                <details class="box"><summary class="small">{{ __('Assignment history') }}</summary>
                    <ul class="timeline small" style="margin-top:8px">
                        @foreach ($assignmentHistory as $a)<li>{{ $a->therapist?->fullName }}<div class="hint">{{ $a->assignedAt->format('d M Y') }} – {{ $a->endedAt?->format('d M Y') ?? __('now') }}</div></li>@endforeach
                    </ul>
                </details>
            @endif
        </div>

        <div class="card">
            <h2>{{ __('Parent') }}</h2>
            <p><b>{{ $child->parent?->Pname }}</b> <span class="chip">{{ $child->parent?->parentCode }}</span></p>
            <p class="small">{{ $child->parent?->email }}<br>{{ $child->parent?->phoneNo }}</p>
            <p class="small muted">{{ $child->address }}</p>
            <a class="btn sm sec" href="{{ route('ngo.notifications.create', ['parentID' => $child->parentID]) }}">{{ __('Send a general notification') }}</a>
        </div>

        <div class="card">
            <h2>{{ __('Child details') }}</h2>
            <table class="small">
                <tr><td class="muted">{{ __('Date of birth') }}</td><td>{{ $child->DOB->format('d M Y') }}</td></tr>
                <tr><td class="muted">{{ __('Screening window') }}</td><td>{{ $child->screeningStartDate()->format('d M Y') }} – {{ $child->screeningEndDate()->format('d M Y') }}</td></tr>
                <tr><td class="muted">{{ __('State') }}</td><td>{{ $child->state ?? '–' }}</td></tr>
                <tr><td class="muted">{{ __('Relationship') }}</td><td>{{ __((string) $child->relationship) }}</td></tr>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    const m = document.getElementById('message'), c = document.getElementById('msgCount');
    const upd = () => { c.textContent = m.value.length; };
    m.addEventListener('input', upd); upd();
})();
</script>
@endsection
