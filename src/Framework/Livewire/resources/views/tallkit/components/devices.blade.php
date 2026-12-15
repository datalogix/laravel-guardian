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
        <tk:item.group>
            @foreach ($items as $item)
                @php($hasChangedIp = filled($item['last_ip_address'] ?? null) && $item['last_ip_address'] !== ($item['ip_address'] ?? null))
                <tk:item wire:key="device-{{ $item['id'] }}">
                    <x-slot:title>
                        {{ $item['name'] ?? __('Unknown device') }}
                        @if ($item['remembered'] ?? false)
                            <tk:badge size="xs" :label="$rememberedLabel ?? __('Remembered')" />
                        @endif
                    </x-slot:title>

                    <x-slot:description>
                        {{ $item['ip_address'] ?? __('Unknown IP') }}
                        @if (filled($item['location'] ?? null))
                            · {{ $item['location'] }}
                        @endif
                        ·
                        @if ($item['current'] ?? false)
                            {{ __('This device') }}
                        @else
                            <tk:time :value="$item['last_active_at'] ?? null" :fallback="__('Never used')" />
                        @endif
                    </x-slot:description>

                    @if (filled($item['logged_in_at'] ?? null) || $hasChangedIp)
                        <tk:text size="xs" variant="subtle">
                            @if (filled($item['logged_in_at'] ?? null))
                                <tk:time :value="$item['logged_in_at']">{{ __('Logged in :time', ['time' => \Illuminate\Support\Carbon::parse($item['logged_in_at'])->diffForHumans()]) }}</tk:time>
                            @endif
                            @if (filled($item['logged_in_at'] ?? null) && $hasChangedIp)
                                ·
                            @endif
                            @if ($hasChangedIp)
                                {{ __('Last active from :ip', ['ip' => filled($item['last_location'] ?? null) ? $item['last_ip_address'].' · '.$item['last_location'] : $item['last_ip_address']]) }}
                            @endif
                        </tk:text>
                    @endif

                    @if ($revoke && ! ($item['current'] ?? false))
                        <x-slot:actions>
                            <tk:button
                                :label="$revokeLabel ?? __('Log out')"
                                :aria-label="($revokeLabel ?? __('Log out')).' '.($item['name'] ?? __('Unknown device'))"
                                :action="$revoke.'('.\Illuminate\Support\Js::from($item['id']).')'"
                                :confirm="$revokeConfirm"
                            />
                        </x-slot:actions>
                    @endif
                </tk:item>
            @endforeach
        </tk:item.group>

        @if ($revokeAll && count($items) > 1)
            <tk:button
                :label="$revokeAllLabel ?? __('Log out of the other devices')"
                :action="$revokeAll"
                :confirm="$revokeAllConfirm"
            />
        @endif
    </div>
@endif
