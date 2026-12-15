<div class="space-y-6">
    <x-guardian::slot place="email-verification-prompt.top" />

    <tk:section
        title:level="1"
        :title="__('Verify your email')"
        :subtitle="__('Click the link we emailed you to verify your address. Didn\'t get it? We can send you another.')"
    >
        <tk:alert.session />

        <x-guardian::slot place="email-verification-prompt.before" />

        <tk:form :alert="false" :toast="false">
            <tk:submit :label="__('Resend verification email')" class="w-full" variant="accent" />
        </tk:form>
    </tk:section>

    <x-guardian::slot place="email-verification-prompt.after" />

    @if ($logoutUrl = guardian()->getLogoutUrl())
        <tk:separator />

        <form method="POST" action="{{ $logoutUrl }}" class="flex justify-center">
            @csrf
            <tk:button type="submit" variant="ghost" :label="__('Log out')" />
        </form>
    @endif
</div>
