{{-- A view gets only the page key, as a closure does: what else it needs comes from `pageProps()`. --}}
@props(['place'])
@use('Illuminate\Support\Str')
@php($page = Str::before($place, '.'))

@foreach (guardian()->getLivewireSlots($place) as $content)
    @if ($content instanceof Closure)
        {!! $content($page) !!}
    @else
        @include($content, ['page' => $page])
    @endif
@endforeach
