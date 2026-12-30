{{-- Other personal details of the child. Needs $options and $child (null when adding). --}}
@php($o = $options)
<div>
    @include('children.partials.input', ['name' => 'mobilePhone', 'label' => __('Mobile phone'), 'value' => $child->mobilePhone ?? '', 'placeholder' => '012-3456789'])
</div>
@include('children.partials.input', ['name' => 'email', 'label' => __('Email address'), 'type' => 'email', 'value' => $child->email ?? '', 'hint' => __('Leave the mobile phone and email empty if your child does not have them.')])
</div>{{-- closes the card --}}
