{{-- Its own live region, unless it goes in one that is already there. --}}
@props(['variant' => 'success', 'live' => true])
<div
    @if ($live) role="{{ $variant === 'danger' ? 'alert' : 'status' }}" @endif
    {{
        $attributes->class([
            'rounded-md border px-3 py-2 text-sm',
            match ($variant) {
                'warning' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-300',
                'danger' => 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300',
                default => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300',
            },
        ])
    }}
>
    {{ $slot }}
</div>
