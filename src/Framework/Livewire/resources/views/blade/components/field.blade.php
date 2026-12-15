{{-- A field bound to the property of the page named `model`, by default its name. --}}
@props([
    'label',
    'name',
    'model' => null,
    'type' => 'text',
    'autocomplete' => null,
    'inputmode' => null,
    'placeholder' => null,
    'autofocus' => false,
    'required' => true,
])
@php
    $model ??= $name;
    $id = $attributes->get('id', $name);
    $describedBy = trim(($errors->has($model) ? $id.'-error ' : '').$attributes->get('aria-describedby', ''));
    $inputAttributes = $attributes->except(['id', 'aria-describedby'])->merge([
        'aria-invalid' => $errors->has($model) ? 'true' : null,
        'aria-describedby' => $describedBy ?: null,
    ]);
@endphp
<div class="space-y-1.5">
    <label for="{{ $id }}" class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">{{ $label }}</label>

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @unless ($attributes->whereStartsWith('wire:model')->isNotEmpty()) wire:model="{{ $model }}" @endunless
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($inputmode) inputmode="{{ $inputmode }}" @endif
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @required($required)
        @if ($autofocus) autofocus @endif
        {{
            $inputAttributes->class([
                'block w-full rounded-md border bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm placeholder:text-zinc-400 focus:ring-2 focus:outline-none dark:bg-zinc-950 dark:text-zinc-100',
                $errors->has($model)
                ? 'border-red-500 focus:ring-red-500/30'
                : 'border-zinc-300 focus:ring-zinc-900/20 dark:border-zinc-700 dark:focus:ring-white/20',
            ])
        }}
    />

    @error($model)
        <p id="{{ $id }}-error" role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>
