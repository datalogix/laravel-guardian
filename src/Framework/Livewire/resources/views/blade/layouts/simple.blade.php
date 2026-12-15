<x-guardian::html :title="$title ?? null">
    <main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">{{ $slot }}</main>
</x-guardian::html>
