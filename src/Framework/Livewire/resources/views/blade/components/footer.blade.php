{{-- The link under a page, in the footer slot of the card. --}}
@props(['text', 'linkLabel', 'href'])
{{ $text }}
<x-guardian::link :href="$href">{{ $linkLabel }}</x-guardian::link>
