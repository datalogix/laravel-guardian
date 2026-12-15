{{-- The field users log in with, as their identifier shows it. --}}
@props(['identifierType', 'name' => 'identifier'])
@php($field = $identifierType->field())
<tk:input
    :attributes="$attributes"
    :$name
    :label="$identifierType->label()"
    :type="$field['type']"
    :inputmode="$field['inputmode']"
    :placeholder="$field['placeholder']"
    :autocomplete="$field['autocomplete']"
    :mask="$field['mask']"
    required
/>
