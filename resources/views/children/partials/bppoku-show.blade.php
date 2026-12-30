{{-- The child's other personal details. Needs $child and $options. --}}
@php
    $o = $options;
    $label = fn ($list, $value) => $value === null || $value === '' ? '–' : ($o[$list][$value] ?? $value);
    $v = fn ($value) => ($value === null || $value === '') ? '–' : $value;
@endphp
@include('children.partials.bppoku-styles')

<section class="card bp">
    <h2 class="bp-h">{{ __('Personal details') }}</h2>
    <table class="kv">
        <tr><th>{{ __('Mobile phone') }}</th><td>{{ $v($child->mobilePhone) }}</td></tr>
        <tr><th>{{ __('Email address') }}</th><td>{{ $v($child->email) }}</td></tr>
    </table>
</section>
