@props(['name', 'model' => null])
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
    <label for="{{ $id }}" class="flex items-start gap-2 text-sm text-zinc-700 dark:text-zinc-300">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="checkbox"
            @unless ($attributes->whereStartsWith('wire:model')->isNotEmpty()) wire:model="{{ $model }}" @endunless
            {{ $inputAttributes->class('mt-0.5 h-4 w-4 accent-zinc-900 dark:accent-zinc-100') }}
        />
        <span>{{ $slot }}</span>
    </label>

    @error($model)
        <p id="{{ $id }}-error" role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>
