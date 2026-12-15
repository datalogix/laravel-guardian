<tk:html :title="filled($title ?? null) ? $title.' - '.config('app.name') : null">
    <tk:layout.auth :bg="false"> {{ $slot }} </tk:layout.auth>
</tk:html>
