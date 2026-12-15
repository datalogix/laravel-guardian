<x-guardian::html :title="$title ?? null">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- The side of the page left for the application, like that of the tallkit layout. --}}
        <div class="hidden bg-zinc-900 lg:block dark:bg-zinc-800"></div>

        <main class="flex flex-col items-center justify-center px-4 py-10">{{ $slot }}</main>
    </div>
</x-guardian::html>
