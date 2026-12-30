{{-- View Layer: MchatQuestionnairePage (P002, Figures 6.2.2.2 and 6.2.2.3). Questions come from mchat_questions (editable by NGO staff). --}}
@extends('layouts.app')
@section('title', __('M-CHAT-R screening'))

@section('content')
@php($total = $questions->count())
<a href="{{ route('screening.index') }}">&larr; {{ __('Choose another child') }}</a>
<h1 style="margin-top:10px">{{ __('M-CHAT-R screening') }}</h1>
<p class="sub">{{ __('For') }} <b>{{ $child->Cname }}</b> ({{ __(':v1 months). Answer about how your child', ['v1' => $child->getAgeInMonths()]) }} <i>{{ __('usually') }}</i> {{ __('behaves. If you have seen a behaviour only a few times and your child does not usually do it, answer No. All :v1 questions are required.', ['v1' => $total]) }}</p>

@if ($error)
    <div class="alert e" role="alert">{{ $error }}</div>
@elseif (! empty($unanswered))
    <div class="alert e" role="alert">{{ __('Please answer all :v1 questions. The unanswered questions are highlighted.', ['v1' => $total]) }}</div>
@endif

<form method="POST" action="{{ route('screening.submit', $child->childID) }}" class="card">
    @csrf
    @foreach ($questions as $question)
        @php($n = $loop->iteration)
        @php($id = $question->questionID)
        @php($missing = in_array($n, $unanswered, true))
        <fieldset class="q {{ $missing ? 'missing' : '' }}" id="q{{ $n }}">
            <legend><span class="qn">{{ $n }}.</span> {{ $question->textFor(app()->getLocale()) }}</legend>
            <div class="opts">
                <label class="opt"><input type="radio" name="answers[{{ $id }}]" value="Yes" {{ ($answers[$id] ?? null) === 'Yes' ? 'checked' : '' }}> {{ __('Yes') }}</label>
                <label class="opt"><input type="radio" name="answers[{{ $id }}]" value="No" {{ ($answers[$id] ?? null) === 'No' ? 'checked' : '' }}> {{ __('No') }}</label>
            </div>
            @if ($missing)
                <div class="err">{{ __('Please answer this question.') }}</div>
            @endif
        </fieldset>
    @endforeach

    <div style="display:flex;gap:10px;margin-top:20px">
        <a class="btn sec" href="{{ route('screening.index') }}">{{ __('Cancel') }}</a>
        <button class="btn" type="submit">{{ __('Submit answers') }}</button>
    </div>
    <p class="disc">{{ __(':v1 the M-CHAT-R (Robins, Fein', ['v1' => $isOfficial ? __('Based on') : __('Adapted by the NGO from')]) }} &amp; {{ __('Barton, 2009). Results are early screening information only and are not a medical diagnosis.') }}</p>
</form>

@if (! empty($unanswered))
<script>document.getElementById('q{{ $unanswered[0] }}').scrollIntoView({block: 'center'});</script>
@endif
@endsection
