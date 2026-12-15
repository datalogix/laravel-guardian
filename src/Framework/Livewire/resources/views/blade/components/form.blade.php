{{--
    After a submit the server refuses, the focus goes to the first error in the form, in document order, like on the
    Inertia pages: an invalid field, or an error with no field of its own (like that of the token of a reset link) in
    a `danger` alert that is its own live region, with `tabindex="-1"`. Only a submit moves the focus, not the request
    of a `wire:model.live`. A POST, so a submit before Livewire is there doesn't put the password in the URL.
--}}
<form
    method="post"
    x-data="{
        isSubmitting: false,
        stopFocusing: null,
        init() {
            this.stopFocusing = Livewire.hook('commit', ({ component, succeed }) => {
                if (component.id !== this.$wire.$id || ! this.isSubmitting) {
                    return;
                }

                this.isSubmitting = false;
                succeed(() =>
                    queueMicrotask(() =>
                        this.$el.querySelector('[aria-invalid=true], [role=alert][tabindex=\'-1\']')?.focus(),
                    ),
                );
            });
        },
        destroy() {
            this.stopFocusing?.();
        },
    }"
    x-on:submit="isSubmitting = true"
    {{ $attributes->class('space-y-4') }}
>
    {{ $slot }}
</form>
