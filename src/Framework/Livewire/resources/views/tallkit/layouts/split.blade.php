<tk:html :title="filled($title ?? null) ? $title.' - '.config('app.name') : null">
    {{-- The side of the page left for the application, like that of the plain Blade layout. --}}
    <tk:layout.auth hero:class="bg-zinc-900 dark:bg-zinc-800"> {{ $slot }} </tk:layout.auth>
</tk:html>
