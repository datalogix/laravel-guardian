@php($field = $identifierKey->field())
<tk:page.auth.reset-password
    identifier:name="login"
    :identifier="$identifierKey->value"
    :identifier:label="$field['label']"
    :identifier:placeholder="$field['placeholder']"
    :identifier:autocomplete="$field['autocomplete']"
    :identifier:mask="$field['mask']"
    title="Reset your password"
    subtitle="Choose a new password for your account"
    new-password-confirmation:label="Confirm new password"
/>
