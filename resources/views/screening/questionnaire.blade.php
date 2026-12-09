{{-- View Layer: MchatQuestionnairePage (P002, Figures 6.2.2.2 and 6.2.2.3) --}}
@extends('layouts.app')
@section('title', 'M-CHAT-R screening')

@section('content')
<a href="{{ route('screening.index') }}">&larr; Choose another child</a>
<h1 style="margin-top:10px">M-CHAT-R screening</h1>
<p class="sub">For <b>{{ $child->childName }}</b> ({{ $child->getAgeInMonths() }} months). Answer about how your child <i>usually</i> behaves.
    If you have seen a behaviour only a few times and your child does not usually do it, answer No. All 20 questions are required.</p>

@if ($error)
    <div class="alert e" role="alert">{{ $error }}</div>
@elseif (! empty($unanswered))
    <div class="alert e" role="alert">Please answer all 20 questions. The unanswered questions are highlighted.</div>
@endif

<form method="POST" action="{{ route('screening.submit', $child->childID) }}" class="card">
    @csrf
    @foreach ($questions as $n => $text)
        @php($missing = in_array($n, $unanswered, true))
        <fieldset class="q {{ $missing ? 'missing' : '' }}" id="q{{ $n }}">
            <legend><span class="qn">{{ $n }}.</span> {{ $text }}</legend>
            <label class="opt"><input type="radio" name="answers[{{ $n }}]" value="Yes" {{ ($answers[$n] ?? null) === 'Yes' ? 'checked' : '' }}> Yes</label>
            <label class="opt"><input type="radio" name="answers[{{ $n }}]" value="No" {{ ($answers[$n] ?? null) === 'No' ? 'checked' : '' }}> No</label>
            @if ($missing)
                <div class="err">Please answer this question.</div>
            @endif
        </fieldset>
    @endforeach

    <div style="display:flex;gap:10px;margin-top:20px">
        <a class="btn sec" href="{{ route('screening.index') }}">Cancel</a>
        <button class="btn" type="submit">Submit answers</button>
    </div>
    <p class="disc">Based on the M-CHAT-R (Robins, Fein &amp; Barton, 2009). Results are early screening information only and are not a medical diagnosis.</p>
</form>

@if (! empty($unanswered))
<script>document.getElementById('q{{ $unanswered[0] }}').scrollIntoView({block: 'center'});</script>
@endif
@endsection
