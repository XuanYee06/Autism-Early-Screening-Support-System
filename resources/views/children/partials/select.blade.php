{{-- One labelled <select>. $options is [value => label] or a plain list. --}}
@php
    $html = preg_replace('/\.(\w+)/', '[$1]', $name);
    $id = str_replace('.', '_', $name);
    $current = (string) old($name, $value ?? '');
    $isList = array_is_list($options);
@endphp
<div class="{{ $class ?? '' }}">
    <label for="{{ $id }}">{{ $label }} @if (!empty($required))<span class="req">*</span>@endif</label>
    <select id="{{ $id }}" name="{{ $html }}" class="{{ $errors->has($name) ? 'invalid' : '' }}">
        @if (!empty($placeholder))<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $key => $text)
            @php($val = $isList ? $text : $key)
            <option value="{{ $val }}" @selected($current === (string) $val)>{{ __($text) }}</option>
        @endforeach
    </select>
    @if ($errors->has($name))<div class="err">{{ $errors->first($name) }}</div>@elseif (!empty($hint))<div class="hint">{{ $hint }}</div>@endif
</div>
