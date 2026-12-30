{{-- Other personal details of the child. Needs $options and $child (null when adding). --}}
@php($o = $options)
<div class="grid2">
    @include('children.partials.input', ['name' => 'militaryIcNo', 'label' => __('Military IC number'), 'value' => $child->militaryIcNo ?? '', 'maxlength' => 12, 'hint' => __('Only if applicable.')])
</div>
<div class="grid2">
    @include('children.partials.select', ['name' => 'maritalStatus', 'label' => __('Marital status'), 'options' => $o['marital_status'], 'value' => $child->maritalStatus ?? 'Not married', 'required' => true])
    @include('children.partials.input', ['name' => 'numberOfChildren', 'label' => __('Number of children'), 'type' => 'number', 'min' => 0, 'max' => 30, 'value' => $child->numberOfChildren ?? 0, 'required' => true])
</div>
<div class="grid3">
    @include('children.partials.input', ['name' => 'homePhone', 'label' => __('Home phone'), 'value' => $child->homePhone ?? '', 'placeholder' => '07-5531234'])
    @include('children.partials.input', ['name' => 'officePhone', 'label' => __('Office phone'), 'value' => $child->officePhone ?? '', 'placeholder' => '03-88881234'])
    @include('children.partials.input', ['name' => 'mobilePhone', 'label' => __('Mobile phone'), 'value' => $child->mobilePhone ?? '', 'placeholder' => '012-3456789'])
</div>
@include('children.partials.input', ['name' => 'email', 'label' => __('Email address'), 'type' => 'email', 'value' => $child->email ?? '', 'hint' => __('Leave the phone numbers and email empty if your child does not have them.')])
</div>{{-- closes the card --}}
