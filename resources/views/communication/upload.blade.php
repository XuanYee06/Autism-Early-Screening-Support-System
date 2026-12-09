{{-- View Layer: Add Picture Card (P003, Figures 6.2.3.5–6.2.3.7) --}}
@extends('layouts.app')
@section('title', 'Add Picture Card')
@section('main_class', 'narrow')

@section('content')
@if ($errors->has('upload'))
    <div class="alert e" role="alert">{{ $errors->first('upload') }}</div>
@endif
<a href="{{ route('communication.board', $child->childID) }}">&larr; Back to board</a>
<h1 style="text-align:center;margin-top:10px">Add Picture Card</h1>
<p class="sub" style="text-align:center">Upload your own picture. It will only be shown on your boards.</p>

<form class="card" method="POST" action="{{ route('communication.upload.store', $child->childID) }}" enctype="multipart/form-data" novalidate>
    @csrf
    <label for="cardName">Card name</label>
    <input id="cardName" name="cardName" value="{{ old('cardName') }}" placeholder="e.g. Grandma" maxlength="100"
           class="{{ $errors->has('cardName') ? 'invalid' : '' }}">
    @error('cardName')<div class="err">{{ $message }}</div>@enderror

    <label for="categoryName">Category</label>
    <select id="categoryName" name="categoryName" class="{{ $errors->has('categoryName') ? 'invalid' : '' }}">
        <option value="">Select a category</option>
        @foreach ($categories as $category)
            <option value="{{ $category }}" {{ old('categoryName') === $category ? 'selected' : '' }}>{{ $category }}</option>
        @endforeach
    </select>
    @error('categoryName')<div class="err">{{ $message }}</div>@enderror

    <label for="imageFile">Picture</label>
    <input id="imageFile" name="imageFile" type="file" accept="image/jpeg,image/png,image/webp" style="border:none;padding:0;min-height:0">
    <div class="hint">JPG, PNG or WebP, up to {{ config('aesss.card_max_kb') / 1024 }} MB.</div>
    @error('imageFile')<div class="err">{{ $message }}</div>@enderror
    <div class="preview" id="preview">Preview</div>

    <label for="speechText">What should the card say?</label>
    <input id="speechText" name="speechText" value="{{ old('speechText') }}" placeholder="e.g. I want to see Grandma" maxlength="255">
    <div class="hint">Leave it empty to use the card name.</div>

    <button class="btn block" type="submit">Upload card</button>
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
