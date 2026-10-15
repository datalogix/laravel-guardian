<tk:page.auth.change-password
    :current-password="$requiresCurrentPassword"
    :logout-url="false"
    title="Update password"
    :subtitle="$requiresCurrentPassword ? 'Enter your current password, then choose a new one.' : 'Choose a new password for your account'"
    new-password-confirmation:label="Confirm new password"
    submit:label="Update password"
/>
