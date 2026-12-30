{{-- View Layer: NGO M-CHAT-R questions (P002, edited by NGO staff) --}}
@extends('layouts.app')
@section('title', __('M-CHAT-R Questions'))

@section('content')
<div class="row">
    <div>
        <h1>{{ __('M-CHAT-R Questions') }}</h1>
        <p class="sub" style="margin:0">{{ __('Parents answer the questions marked') }} <b>{{ __('Shown') }}</b>, {{ __('in this order. Changes apply to new screenings only; past results keep the questions they were answered with.') }}</p>
    </div>
    <a class="btn sm" href="{{ route('ngo.questions.create') }}">{{ __('Add question') }}</a>
</div>

@if ($errors->has('questions'))
    <div class="alert e" role="alert">{{ $errors->first('questions') }}</div>
@endif

@if ($isOfficial)
    <div class="alert ok" role="status" style="margin-top:14px">{{ __('Parents currently get the') }} <b>{{ __('official M-CHAT-R') }}</b>: {{ __('the 20 original items with the official cut-offs.') }}</div>
@else
    <div class="alert w" role="status" style="margin-top:14px">
        <b>{{ __('The questionnaire has been changed from the official M-CHAT-R.') }}</b>
        {{ __('The official cut-offs (0–2 Low, 3–7 Medium, 8–20 High) were validated only for the 20 original items as worded by the authors, so results from a changed questionnaire are less reliable. Parents see "Adapted by the NGO from the M-CHAT-R" under the questions.') }}
    </div>
@endif

<div class="card" style="padding:8px 0">
    <table class="qtable">
        <thead><tr><th style="width:40px">#</th><th>{{ __('Question') }}</th><th style="width:90px">{{ __('At-risk answer') }}</th><th style="width:240px;text-align:right">{{ __('Actions') }}</th></tr></thead>
        <tbody>
        @php($shownNumber = 0)
        @foreach ($questions as $question)
            <tr class="{{ $question->isActive ? '' : 'off' }}">
                <td>@if ($question->isActive){{ ++$shownNumber }}@else&ndash;@endif</td>
                <td>
                    {{ $question->questionText }}
                    <div>
                        @if ($question->isOfficial())
                            <span class="tag">{{ __('Official item :v1', ['v1' => $question->officialItem]) }}</span>
                            @if ($question->isModified())<span class="tag edit">{{ __('Edited') }}</span>@endif
                        @else
                            <span class="tag new">{{ __('Added by NGO') }}</span>
                        @endif
                        @unless ($question->isActive)<span class="tag off">{{ __('Hidden') }}</span>@endunless
                        @if (filled($question->questionText_ms))<span class="tag">{{ __('BM') }}</span>@endif
                        @if (filled($question->questionText_zh))<span class="tag">中文</span>@endif
                    </div>
                </td>
                <td><b>{{ $question->atRiskAnswer }}</b></td>
                <td class="acts">
                    <form method="POST" action="{{ route('ngo.questions.move', $question->questionID) }}">@csrf @method('PATCH')
                        <input type="hidden" name="direction" value="up">
                        <button class="iconbtn" type="submit" title="{{ __('Move up') }}" aria-label="{{ __('Move up') }}" @disabled($loop->first)>&uarr;</button>
                    </form>
                    <form method="POST" action="{{ route('ngo.questions.move', $question->questionID) }}">@csrf @method('PATCH')
                        <input type="hidden" name="direction" value="down">
                        <button class="iconbtn" type="submit" title="{{ __('Move down') }}" aria-label="{{ __('Move down') }}" @disabled($loop->last)>&darr;</button>
                    </form>
                    <a class="btn sm sec" style="margin-left:4px" href="{{ route('ngo.questions.edit', $question->questionID) }}">{{ __('Edit') }}</a>
                    <form method="POST" action="{{ route('ngo.questions.toggle', $question->questionID) }}">@csrf @method('PATCH')
                        <button class="btn sm sec" style="margin-left:4px" type="submit">{{ $question->isActive ? __('Hide') : __('Show') }}</button>
                    </form>
                    @unless ($question->isOfficial())
                        <form method="POST" action="{{ route('ngo.questions.destroy', $question->questionID) }}" onsubmit="return confirm('Delete this question? Past results are not affected.')">@csrf @method('DELETE')
                            <button class="linkbtn danger" style="margin-left:6px" type="submit">{{ __('Delete') }}</button>
                        </form>
                    @endunless
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="card">
    <h2>{{ __('Risk cut-offs') }}</h2>
    <p class="sub" style="margin-bottom:6px">{{ __('One point is scored for each at-risk answer. :v1 questions are shown, so scores run from 0 to :v2', ['v1' => $activeCount, 'v2' => $activeCount]) }}.</p>
    @if ($cutOffProblem)
        <div class="alert e" role="alert">{{ $cutOffProblem }}</div>
    @endif
    <form method="POST" action="{{ route('ngo.questions.scoring') }}">
        @csrf @method('PUT')
        @php($low = (int) old('lowMax', $settings->lowMax))
        @php($medium = (int) old('mediumMax', $settings->mediumMax))
        <div class="grid2">
            <div>
                <label for="lowMax">{{ __('Low risk: score 0 up to') }}</label>
                <input id="lowMax" name="lowMax" type="number" min="0" max="{{ $activeCount }}" value="{{ $low }}" class="{{ $errors->has('lowMax') ? 'invalid' : '' }}">
                @error('lowMax')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="mediumMax">{{ __('Medium risk: up to') }}</label>
                <input id="mediumMax" name="mediumMax" type="number" min="0" max="{{ $activeCount }}" value="{{ $medium }}" class="{{ $errors->has('mediumMax') ? 'invalid' : '' }}">
                @error('mediumMax')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>
        <p class="hint">{{ __('Saved: Low 0–:v1, Medium :v2–:v3, High :v4 and above. Official M-CHAT-R: 2 and 7.', ['v1' => $settings->lowMax, 'v2' => $settings->lowMax + 1, 'v3' => $settings->mediumMax, 'v4' => $settings->mediumMax + 1]) }}</p>
        <button class="btn" type="submit" style="margin-top:14px">{{ __('Save cut-offs') }}</button>
    </form>
</div>

<div class="card">
    <h2>{{ __('Restore the official M-CHAT-R') }}</h2>
    <p class="sub" style="margin-bottom:12px">{{ __('Puts back the 20 original items with their wording, at-risk answers and order, and the cut-offs 2 and 7. Questions added by the NGO are hidden, not deleted, and translations are kept.') }}</p>
    <form method="POST" action="{{ route('ngo.questions.reset') }}" onsubmit="return confirm('Restore the official M-CHAT-R questions and cut-offs?')">
        @csrf
        <button class="btn sec" type="submit">{{ __('Restore official M-CHAT-R') }}</button>
    </form>
</div>
@endsection
