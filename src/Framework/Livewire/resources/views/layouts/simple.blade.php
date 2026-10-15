<tk:html>
    <tk:layout.auth :bg="false">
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
