{{-- View Layer: Add Picture Card (P003, Figures 6.2.3.5–6.2.3.7) --}}
@extends('layouts.app')
@php($card = $card ?? null)
@section('title', $card ? 'Edit Picture Card' : 'Add Picture Card')
@section('main_class', 'narrow')

@section('content')
@if ($errors->has('upload'))
    <div class="alert e" role="alert">{{ $errors->first('upload') }}</div>
@endif
<a href="{{ route('communication.board', $child->childID) }}">&larr; {{ __('Back to board') }}</a>
<h1 style="text-align:center;margin-top:10px">{{ $card ? __('Edit Picture Card') : __('Add Picture Card') }}</h1>
<p class="sub" style="text-align:center">{{ $card ? __('Change the name, category, words or picture of your card.') : __('Upload your own picture. It will only be shown on your boards.') }}</p>

<form class="card" method="POST" action="{{ $card ? route('communication.cards.update', [$child->childID, $card->cardID]) : route('communication.upload.store', $child->childID) }}" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($card) @method('PUT') @endif
    <label for="cardName">{{ __('Card name') }}</label>
    <input id="cardName" name="cardName" value="{{ old('cardName', $card?->cardName) }}" placeholder="{{ __('e.g. Grandma') }}" maxlength="100"
           class="{{ $errors->has('cardName') ? 'invalid' : '' }}">
    @error('cardName')<div class="err">{{ $message }}</div>@enderror

    <label for="categoryName">{{ __('Category') }}</label>
    <select id="categoryName" name="categoryName" class="{{ $errors->has('categoryName') ? 'invalid' : '' }}">
        <option value="">{{ __('Select a category') }}</option>
        @foreach ($categories as $category)
            <option value="{{ $category }}" {{ old('categoryName', $card?->categoryName) === $category ? 'selected' : '' }}>{{ $category }}</option>
        @endforeach
    </select>
    @error('categoryName')<div class="err">{{ $message }}</div>@enderror

    <label for="imageFile">{{ __('Picture') }}</label>
    <input id="imageFile" name="imageFile" type="file" accept="image/jpeg,image/png,image/webp" style="border:none;padding:0;min-height:0">
    <div class="hint">{{ __('JPG, PNG or WebP, up to :v1 MB.', ['v1' => config('aesss.card_max_kb') / 1024]) }}@if ($card) {{ __('Leave empty to keep the current picture.') }}@endif</div>
    @error('imageFile')<div class="err">{{ $message }}</div>@enderror
    <div class="preview" id="preview">@if ($card)<img src="{{ $card->imageURL }}" alt="">@else {{ __('Preview') }} @endif</div>

    <label for="speechText">{{ __('What should the card say?') }}</label>
    <input id="speechText" name="speechText" value="{{ old('speechText', $card?->speechText) }}" placeholder="{{ __('e.g. I want to see Grandma') }}" maxlength="255">
    <div class="hint">{{ __('Leave it empty to use the card name.') }}</div>

    @php($scope = old('scope', $card && $card->childID ? 'child' : 'all'))
    <label>{{ __('Show this card on') }}</label>
    <label class="radio"><input type="radio" name="scope" value="all" @checked($scope === 'all')> {{ __('All my children\'s boards') }}</label>
    <label class="radio"><input type="radio" name="scope" value="child" @checked($scope === 'child')> {{ __('Only :name\'s board', ['name' => $card && $card->childID && $card->childID !== $child->childID ? __('the child it was made for') : $child->CFName]) }}</label>

    <button class="btn block" type="submit">{{ $card ? __('Save changes') : __('Upload card') }}</button>
</form>

<script>
document.getElementById('imageFile').addEventListener('change', function () {
    const box = document.getElementById('preview');
    const f = this.files[0];
    box.innerHTML = 'Preview';
    if (f && f.type.startsWith('image/')) {
        const img = new Image();
        img.src = URL.createObjectURL(f);
        box.innerHTML = '';
        box.appendChild(img);
    }
});
</script>
@endsection
