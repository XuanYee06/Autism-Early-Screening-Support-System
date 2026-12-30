{{-- Parent Portal: compare two screenings of the same child --}}
@extends('layouts.app')
@section('title', __('Compare results'))

@section('content')
@php($labels = ['LOW' => __('Low risk'), 'MEDIUM' => __('Medium risk'), 'HIGH' => __('High risk')])
@php($riskA = $a->result?->riskLevel ?? $a->riskLevel)
@php($riskB = $b->result?->riskLevel ?? $b->riskLevel)
@php($diff = $b->totalScore - $a->totalScore)
@php($better = $rows->where('status', 'better')->count())
@php($worse = $rows->where('status', 'worse')->count())
<p><a href="{{ route('reports.index') }}">&larr; {{ __('My Reports') }}</a></p>
<div class="page-head">
    <div>
        <h1>{{ __('Compare results') }}</h1>
        <p class="sub">{{ __('See how :name\'s answers changed between two screenings.', ['name' => $child->CFName]) }}</p>
    </div>
</div>

<form method="GET" class="card filters" style="grid-template-columns:repeat(3,1fr);margin-top:0" data-autosubmit>
    <div><label for="child">{{ __('Child') }}</label>
        <select id="child" name="child" onchange="this.form.a.value='';this.form.b.value='';this.form.submit()">
            @foreach ($children as $c)<option value="{{ $c->childID }}" @selected($c->childID === $child->childID)>{{ $c->Cname }}</option>@endforeach
        </select></div>
    <div><label for="a">{{ __('Earlier screening') }}</label>
        <select id="a" name="a" onchange="this.form.submit()">@foreach ($tests as $t)<option value="{{ $t->testID }}" @selected($t->testID === $a->testID)>{{ $t->dateTaken->format('d M Y') }} &middot; {{ __('Score') }} {{ $t->totalScore }}</option>@endforeach</select></div>
    <div><label for="b">{{ __('Later screening') }}</label>
        <select id="b" name="b" onchange="this.form.submit()">@foreach ($tests as $t)<option value="{{ $t->testID }}" @selected($t->testID === $b->testID)>{{ $t->dateTaken->format('d M Y') }} &middot; {{ __('Score') }} {{ $t->totalScore }}</option>@endforeach</select></div>
</form>

<div class="compare-head">
    @foreach ([[$a, $riskA, __('Earlier')], [$b, $riskB, __('Later')]] as [$t, $r, $tag])
        <div class="card cmp risk-border-{{ strtolower($r) }}" style="margin:0">
            <span class="pill">{{ $tag }}</span>
            <div class="muted small" style="margin-top:6px">{{ $t->dateTaken->format('d M Y') }} &middot; {{ $t->childAgeInMonths }} {{ __('months old') }}</div>
            <div style="display:flex;align-items:baseline;gap:10px;margin:8px 0">
                <span class="score">{{ $t->totalScore }}</span><span class="muted">/ {{ $t->getQuestionCount() ?: 20 }}</span>
                <span class="badge risk-{{ strtolower($r) }}">{{ $labels[$r] }}</span>
            </div>
            <a class="small" href="{{ route('reports.show', $t->testID) }}">{{ __('View report') }}</a> &middot;
            <a class="small" href="{{ route('reports.download', $t->testID) }}">{{ __('Download PDF') }}</a>
        </div>
        @if ($loop->first)
            <div class="cmp-arrow {{ $diff < 0 ? 'down' : ($diff > 0 ? 'up' : '') }}">
                <b>{{ $diff > 0 ? '+' : '' }}{{ $diff }}</b>
                <span>{{ $diff < 0 ? __('fewer at-risk answers') : ($diff > 0 ? __('more at-risk answers') : __('no change')) }}</span>
            </div>
        @endif
    @endforeach
</div>

<div class="alert {{ $diff < 0 ? 'ok' : ($diff > 0 ? 'w' : '') }}" style="{{ $diff === 0 ? 'background:#EEF3FB;border:1px solid #C9D8F0' : '' }}">
    @if ($diff < 0)
        {{ __('The score went down from :a to :b. :better answer(s) are no longer at risk.', ['a' => $a->totalScore, 'b' => $b->totalScore, 'better' => $better]) }}
    @elseif ($diff > 0)
        {{ __('The score went up from :a to :b. :worse answer(s) became at risk. Please talk to a healthcare professional.', ['a' => $a->totalScore, 'b' => $b->totalScore, 'worse' => $worse]) }}
    @else
        {{ __('The score stayed the same (:a).', ['a' => $a->totalScore]) }}
    @endif
    @if ($riskA !== $riskB) {{ __('The risk level changed from :from to :to.', ['from' => $labels[$riskA], 'to' => $labels[$riskB]]) }}@endif
</div>

@if ($tests->count() > 2)
    <div class="card"><h2>{{ __('All screenings of :name', ['name' => $child->CFName]) }}</h2>@include('partials.score-chart', ['tests' => $tests])</div>
@endif

<div class="card">
    <div class="row">
        <h2 style="margin:0">{{ __('Answers side by side') }}</h2>
        <label class="small" style="margin:0;font-weight:normal;display:flex;gap:6px;align-items:center"><input type="checkbox" id="onlyChanged" style="width:auto;min-height:0" @checked($better + $worse > 0)> {{ __('Show only answers that changed') }} ({{ $better + $worse }})</label>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin:10px 0">
        <span class="pill ok">{{ __('Improved') }}: {{ $better }}</span>
        <span class="badge risk-high" style="font-size:12px">{{ __('Needs attention') }}: {{ $worse }}</span>
        <span class="pill">{{ __('Still at risk') }}: {{ $rows->where('status', 'same_risk')->count() }}</span>
    </div>
    <table id="cmpTable">
        <thead><tr><th>#</th><th>{{ __('Question') }}</th><th>{{ $a->dateTaken->format('d M Y') }}</th><th>{{ $b->dateTaken->format('d M Y') }}</th><th>{{ __('Change') }}</th></tr></thead>
        <tbody>
        @foreach ($rows as $r)
            <tr data-status="{{ $r->status }}" class="{{ in_array($r->status, ['better', 'worse']) ? 'changed' : 'same' }}">
                <td>{{ $r->number }}</td>
                <td>{{ $r->question }}</td>
                <td><span class="{{ $r->riskA ? 'ans-risk' : '' }}">{{ $r->answerA ? __($r->answerA) : '–' }}</span></td>
                <td><span class="{{ $r->riskB ? 'ans-risk' : '' }}">{{ $r->answerB ? __($r->answerB) : '–' }}</span></td>
                <td>
                    @if ($r->status === 'better')<span class="pill ok">&#8595; {{ __('Improved') }}</span>
                    @elseif ($r->status === 'worse')<span class="badge risk-high" style="font-size:12px">&#8593; {{ __('Needs attention') }}</span>
                    @elseif ($r->status === 'same_risk')<span class="pill">{{ __('Still at risk') }}</span>
                    @else<span class="muted small">{{ __('No concern') }}</span>@endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="disc">{{ __('Answers in red scored a point (at-risk answer). This comparison is for information only and is not a medical diagnosis.') }}</p>
</div>
<script>
(function () {
    const box = document.getElementById('onlyChanged');
    function sync() { document.querySelectorAll('#cmpTable tr.same').forEach(tr => tr.hidden = box.checked); }
    box.addEventListener('change', sync); sync();
})();
</script>
@endsection
