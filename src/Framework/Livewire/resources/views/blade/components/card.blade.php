{{--
    What the pages of the Inertia AuthLayout show: the title, the status and the card, with the top, before and after
    slots, and a `footer` slot for the links under it. The `top` slot is placed here, not in the layout, so it stays
    when the application gives the page a layout of its own.
--}}
@props(['title', 'description' => null, 'page' => null, 'wide' => false])
@php
    $status = session('status');
    $variant = match (session('status_type')) {
        'danger', 'error' => 'danger',
        'warning' => 'warning',
        default => 'success',
    };
@endphp
<div {{ $attributes->class(['mx-auto w-full', $wide ? 'max-w-2xl' : 'max-w-sm']) }}>
    @if ($page)
        <x-guardian::slot :place="$page.'.top'" />
    @endif

    <div class="mb-6 text-center">
        <h1 class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">{{ $title }}</h1>
        @if ($description)
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $description }}</p>
        @endif
    </div>

    {{-- Always there: a screen reader tells what a request puts in a live region, not one that comes with it. --}}
    <div role="{{ $variant === 'danger' ? 'alert' : 'status' }}">
        @if ($status)
            <x-guardian::alert :variant="$variant" :live="false" class="mb-4">{{ $status }}</x-guardian::alert>
        @endif
    </div>

    <div class="space-y-6 rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        @if ($page)
            <x-guardian::slot :place="$page.'.before'" />
        @endif

        {{ $slot }}

        @if ($page)
            <x-guardian::slot :place="$page.'.after'" />
        @endif
    </div>

    @isset($footer)
        <div class="mt-4 text-center text-sm text-zinc-600 dark:text-zinc-400">{{ $footer }}</div>
    @endisset
</div>
