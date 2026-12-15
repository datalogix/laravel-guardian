@props(['href'])
<a
    href="{{ $href }}"
    {{ $attributes->class('font-medium text-zinc-900 underline underline-offset-4 hover:no-underline dark:text-zinc-100') }}
>{{ $slot }}</a>
