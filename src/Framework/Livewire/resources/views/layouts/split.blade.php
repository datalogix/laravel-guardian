<tk:html>
    <tk:layout.auth>
        <x-slot:hero>
            &nbsp;
        </x-slot:hero>

        @if ($page ?? null)
            <x-guardian::slot :name="$page.'.top'" />
            <x-guardian::slot :name="$page.'.before'" />
        @endif

        {{ $slot }}

        @if ($page ?? null)
            <x-guardian::slot :name="$page.'.after'" />
        @endif
    </tk:layout.auth>
</tk:html>
