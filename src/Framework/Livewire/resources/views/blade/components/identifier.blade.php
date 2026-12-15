{{-- The field users log in with, as their identifier shows it, masked with the `x-mask` Livewire brings. --}}
@props(['identifierType', 'name' => 'identifier', 'autofocus' => false])
@php($field = $identifierType->field())
<x-guardian::field
    :attributes="$attributes->merge(filled($field['mask']) ? ['x-mask' => $field['mask']] : [])"
    :$name
    :label="$identifierType->label()"
    :type="$field['type']"
    :inputmode="$field['inputmode']"
    :placeholder="$field['placeholder']"
    :autocomplete="$field['autocomplete']"
    :$autofocus
/>
