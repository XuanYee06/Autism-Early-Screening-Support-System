{{-- View Layer: add or edit one M-CHAT-R question (NGO staff) --}}
@extends('layouts.app')
@php($editing = $question->exists)
@section('title', $editing ? 'Edit question' : 'Add question')
@section('main_class', 'wide')

@section('content')
<a href="{{ route('ngo.questions.index') }}">&larr; {{ __('Back to questions') }}</a>
<h1 style="margin-top:10px">{{ $editing ? __('Edit question') : __('Add question') }}</h1>
<p class="sub">
    @if ($editing && $question->isOfficial())
        {{ __('Official M-CHAT-R item :v1. Rewording an official item makes the questionnaire differ from the validated M-CHAT-R.', ['v1' => $question->officialItem]) }}
    @else
        {{ __('The new question is added at the end of the list and shown to parents straight away.') }}
    @endif
</p>

<form method="POST" action="{{ $editing ? route('ngo.questions.update', $question->questionID) : route('ngo.questions.store') }}" class="card">
    @csrf
    @if ($editing) @method('PUT') @endif

    <label for="questionText">{{ __('Question (English)') }} <span class="req">*</span></label>
    <textarea id="questionText" name="questionText" rows="3" maxlength="500" class="{{ $errors->has('questionText') ? 'invalid' : '' }}">{{ old('questionText', $question->questionText) }}</textarea>
    @error('questionText')<div class="err">{{ $message }}</div>@enderror
    @if ($editing && ($official = $question->officialVersion()) && $question->isModified())
        <div class="hint">{{ __('Official wording: ":v1" (at-risk answer: :v2', ['v1' => $official['questionText'], 'v2' => $official['atRiskAnswer']]) }})</div>
    @endif

    <label for="questionText_ms">{{ __('Bahasa Melayu (optional)') }}</label>
    <textarea id="questionText_ms" name="questionText_ms" rows="2" maxlength="500">{{ old('questionText_ms', $question->questionText_ms) }}</textarea>
    @error('questionText_ms')<div class="err">{{ $message }}</div>@enderror

    <label for="questionText_zh">{{ __('中文 Chinese (optional)') }}</label>
    <textarea id="questionText_zh" name="questionText_zh" rows="2" maxlength="500">{{ old('questionText_zh', $question->questionText_zh) }}</textarea>
    @error('questionText_zh')<div class="err">{{ $message }}</div>@enderror
    <div class="hint">{{ __('Parents who chose Bahasa Melayu or 中文 see the translation; if it is empty they see the English text.') }}</div>

    <label>{{ __('At-risk answer') }} <span class="req">*</span></label>
    @php($risk = old('atRiskAnswer', $question->atRiskAnswer ?? 'No'))
    <div class="seg">
        <label class="{{ $risk === 'Yes' ? 'on' : '' }}"><input type="radio" name="atRiskAnswer" value="Yes" @checked($risk === 'Yes')> {{ __('Yes scores 1 point') }}</label>
        <label class="{{ $risk === 'No' ? 'on' : '' }}"><input type="radio" name="atRiskAnswer" value="No" @checked($risk === 'No')> {{ __('No scores 1 point') }}</label>
    </div>
    @error('atRiskAnswer')<div class="err">{{ $message }}</div>@enderror
    <div class="hint">{{ __('The answer that suggests a concern. For most M-CHAT-R items it is No; for items 2, 5 and 12 it is Yes.') }}</div>

    <div style="display:flex;gap:10px;margin-top:22px">
        <a class="btn sec" href="{{ route('ngo.questions.index') }}">{{ __('Cancel') }}</a>
        <button class="btn" type="submit">{{ $editing ? __('Save changes') : __('Add question') }}</button>
    </div>
</form>

<script>
document.querySelectorAll('.seg input').forEach(function (r) {
    r.addEventListener('change', function () {
        document.querySelectorAll('.seg label').forEach(l => l.classList.toggle('on', l.querySelector('input').checked));
    });
});
</script>
@endsection
