<div class="space-y-6">
    <x-guardian::slot place="forgot-password.top" />

    <tk:section
        title:level="1"
        :title="__('Forgot your password?')"
        :subtitle="$identifierType->forgotPasswordDescription()"
    >
        <tk:alert.session />

        <x-guardian::slot place="forgot-password.before" />

        <tk:form :alert="false" :toast="false">
            <x-guardian::identifier :identifier-type="$identifierType" autofocus />

            <tk:submit :label="__('Send reset link')" class="w-full" variant="accent" />
        </tk:form>
    </tk:section>

    <x-guardian::slot place="forgot-password.after" />

    @if ($loginUrl = guardian()->getLoginUrl())
        <x-guardian::footer :text="__('Remembered your password?')" :link-label="__('Log in')" :href="$loginUrl" />
    @endif
</div>
