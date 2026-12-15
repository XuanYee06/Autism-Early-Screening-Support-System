{{-- One labelled input. $name uses dots for nested fields, e.g. nextOfKin.fullName --}}
@php
    $html = preg_replace('/\.(\w+)/', '[$1]', $name);
    $id = str_replace('.', '_', $name);
    $current = old($name, $value ?? '');
@endphp
<div class="{{ $class ?? '' }}">
    <label for="{{ $id }}">{{ $label }} @if (!empty($required))<span class="req">*</span>@endif</label>
    @if (($type ?? 'text') === 'textarea')
        <textarea id="{{ $id }}" name="{{ $html }}" rows="2" class="{{ $errors->has($name) ? 'invalid' : '' }}">{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $html }}" type="{{ $type ?? 'text' }}" value="{{ $current }}"
               @isset($placeholder) placeholder="{{ $placeholder }}" @endisset
               @isset($max) max="{{ $max }}" @endisset
               @isset($min) min="{{ $min }}" @endisset
               @isset($maxlength) maxlength="{{ $maxlength }}" @endisset
               @isset($inputmode) inputmode="{{ $inputmode }}" @endisset
               class="{{ $errors->has($name) ? 'invalid' : '' }}">
    @endif
    @if ($errors->has($name))<div class="err">{{ $errors->first($name) }}</div>@elseif (!empty($hint))<div class="hint">{{ $hint }}</div>@endif
</div>
