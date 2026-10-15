@props(['name'])

@foreach (guardian()->getLivewireSlot($name) as $content)
    @if ($content instanceof Closure)
        {!! $content(\Illuminate\Support\Str::before($name, '.')) !!}
    @else
        @include($content)
    @endif
@endforeach
