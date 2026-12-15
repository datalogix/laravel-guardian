{{-- Disabled during any request of the page, so a second click can't run an action twice. --}}
@props(['type' => 'button', 'variant' => 'primary', 'full' => false])
<button
    type="{{ $type }}"
    wire:loading.attr="disabled"
    {{
        $attributes->class([
            'inline-flex items-center justify-center rounded-md px-4 py-2 text-sm font-medium focus:ring-2 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60',
            'w-full' => $full,
            match ($variant) {
                'secondary' => 'border border-zinc-300 bg-white text-zinc-900 hover:bg-zinc-50 focus:ring-zinc-900/20 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:bg-zinc-800 dark:focus:ring-white/20',
                'danger' => 'bg-red-600 text-white hover:bg-red-500 focus:ring-red-600/40',
                default => 'bg-zinc-900 text-white hover:bg-zinc-800 focus:ring-zinc-900/40 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200 dark:focus:ring-white/40',
            },
        ])
    }}
>
    {{ $slot }}
</button>
