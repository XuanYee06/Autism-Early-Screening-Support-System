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
        <tr><th>{{ __('Military IC number') }}</th><td>{{ $v($child->militaryIcNo) }}</td></tr>
        <tr><th>{{ __('Marital status') }}</th><td>{{ __($label('marital_status', $child->maritalStatus)) }}</td></tr>
        <tr><th>{{ __('Number of children') }}</th><td>{{ $child->numberOfChildren ?? 0 }}</td></tr>
        <tr><th>{{ __('Home / office / mobile phone') }}</th><td>{{ $v($child->homePhone) }} &nbsp;/&nbsp; {{ $v($child->officePhone) }} &nbsp;/&nbsp; {{ $v($child->mobilePhone) }}</td></tr>
        <tr><th>{{ __('Email address') }}</th><td>{{ $v($child->email) }}</td></tr>
    </table>
</section>
