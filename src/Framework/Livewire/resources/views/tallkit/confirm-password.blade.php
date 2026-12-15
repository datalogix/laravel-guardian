<div class="space-y-6">
    <x-guardian::slot place="confirm-password.top" />

    <tk:section
        title:level="1"
        :title="__('Confirm your password')"
        :subtitle="__('This is a secure area. Please confirm your password before continuing.')"
    >
        <tk:alert.session />

        <x-guardian::slot place="confirm-password.before" />

        <tk:form :alert="false" :toast="false">
            <tk:password
                :label="__('Password')"
                placeholder
                name="password"
                required
                autocomplete="current-password"
                autofocus
            />

            <tk:submit :label="__('Confirm')" class="w-full" variant="accent" />
        </tk:form>
    </tk:section>

    <x-guardian::slot place="confirm-password.after" />
</div>
