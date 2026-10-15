<tk:page.auth.verify-email
    title="Verify your email"
    :subtitle="__('Click the link we emailed you to verify your address. Didn\'t get it? We can send you another.')"
    :logout-url="guardian()->logoutUrl() ?: false"
/>
