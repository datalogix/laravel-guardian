{{-- The document around both layouts, like tk:html around those of tallkit. --}}
@props(['title' => null])
@use('Illuminate\Support\Facades\Vite')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    {{-- Native controls, like the checkbox and the autofill, follow the dark mode too. --}}
    <meta name="color-scheme" content="light dark" />
    <title>{{ filled($title) ? $title.' - '.config('app.name') : config('app.name') }}</title>
    {{--
        The CSS the application builds from these views with Tailwind. Until it is built, or the dev server runs, the
        pages show without it rather than failing on the missing manifest.
    --}}
    @if (($assets = config('guardian.livewire.assets')) && (Vite::isRunningHot() || Vite::manifestHash() !== null))
        @vite($assets)
    @endif
    @livewireStyles
</head>
<body class="bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
    {{ $slot }}
    @livewireScripts
</body>
</html>
