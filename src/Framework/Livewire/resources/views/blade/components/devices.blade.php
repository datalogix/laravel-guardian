{{--
    The devices a user is logged in on, like the sessions and the trusted devices of the plugins. `revoke` and
    `revokeAll` are actions of the page, the first given the id of the item as JSON, so a string id works too. The
    dates may be Carbon instances or strings.
--}}
@props([
    'items' => [],
    'revoke' => null,
    'revokeAll' => null,
    'revokeLabel' => null,
    'revokeAllLabel' => null,
    'revokeConfirm' => null,
    'revokeAllConfirm' => null,
    'rememberedLabel' => null,
])
@if (count($items) > 0)
    <div {{ $attributes->class('space-y-4') }}>
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @foreach ($items as $item)
                @php
                    $hasChangedIp = filled($item['last_ip_address'] ?? null) && $item['last_ip_address'] !== ($item['ip_address'] ?? null);
                    $lastActiveAt = filled($item['last_active_at'] ?? null) ? \Illuminate\Support\Carbon::parse($item['last_active_at']) : null;
                    $loggedInAt = filled($item['logged_in_at'] ?? null) ? \Illuminate\Support\Carbon::parse($item['logged_in_at']) : null;
                @endphp
                <li wire:key="device-{{ $item['id'] }}" class="flex items-center justify-between gap-4 py-3 text-sm">
                    <div>
                        <p class="font-medium text-zinc-900 dark:text-zinc-100">
                            {{ $item['name'] ?? __('Unknown device') }}
                            @if ($item['remembered'] ?? false)
                                <span class="ms-1 rounded bg-zinc-100 px-1.5 py-0.5 text-xs font-normal text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">{{ $rememberedLabel ?? __('Remembered') }}</span>
                            @endif
                        </p>
                        <p class="text-zinc-600 dark:text-zinc-400">
                            {{ $item['ip_address'] ?? __('Unknown IP') }}
                            @if (filled($item['location'] ?? null))
                                · {{ $item['location'] }}
                            @endif
                            ·
                            @if ($item['current'] ?? false)
                                {{ __('This device') }}
                            @elseif ($lastActiveAt)
                                <time
                                    datetime="{{ $lastActiveAt->toIso8601String() }}"
                                    title="{{ $lastActiveAt->isoFormat('LLL') }}"
                                >{{ $lastActiveAt->diffForHumans() }}</time>
                            @else
                                {{ __('Never used') }}
                            @endif
                        </p>
                        @if ($loggedInAt || $hasChangedIp)
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                @if ($loggedInAt)
                                    <time
                                        datetime="{{ $loggedInAt->toIso8601String() }}"
                                        title="{{ $loggedInAt->isoFormat('LLL') }}"
                                    >{{ __('Logged in :time', ['time' => $loggedInAt->diffForHumans()]) }}</time>
                                @endif
                                @if ($loggedInAt && $hasChangedIp)
                                    ·
                                @endif
                                @if ($hasChangedIp)
                                    {{ __('Last active from :ip', ['ip' => filled($item['last_location'] ?? null) ? $item['last_ip_address'].' · '.$item['last_location'] : $item['last_ip_address']]) }}
                                @endif
                            </p>
                        @endif
                    </div>

                    @if ($revoke && ! ($item['current'] ?? false))
                        <button
                            type="button"
                            wire:click="{{ $revoke }}({{ \Illuminate\Support\Js::from($item['id']) }})"
                            @if ($revokeConfirm) wire:confirm="{{ $revokeConfirm }}" @endif
                            wire:loading.attr="disabled"
                            class="text-red-600 underline underline-offset-4 hover:no-underline disabled:opacity-60 dark:text-red-400"
                        >
                            {{ $revokeLabel ?? __('Log out') }}
                            <span class="sr-only">{{ $item['name'] ?? __('Unknown device') }}</span>
                        </button>
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($revokeAll && count($items) > 1)
            <x-guardian::button variant="secondary" wire:click="{{ $revokeAll }}" :wire:confirm="$revokeAllConfirm">
                {{ $revokeAllLabel ?? __('Log out of the other devices') }}
            </x-guardian::button>
        @endif
    </div>
@endif
