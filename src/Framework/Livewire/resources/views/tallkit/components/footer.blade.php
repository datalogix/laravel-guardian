{{-- The link under a page, below its after slot. --}}
@props(['text', 'linkLabel', 'href'])
<tk:separator />

<div class="flex justify-center gap-1">
    <tk:text :label="$text" />
    <tk:link :label="$linkLabel" :href="$href" />
</div>
