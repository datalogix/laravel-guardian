@php($field = $identifierKey->field())
<tk:page.auth.login
    identifier:name="login"
    :identifier="$identifierKey->value"
    :identifier:label="$field['label']"
    :identifier:placeholder="$field['placeholder']"
    :identifier:autocomplete="$field['autocomplete']"
    :identifier:mask="$field['mask']"
    :forgot-password-url="guardian()->forgotPasswordUrl() ?: false"
    :sign-up-url="guardian()->signUpUrl() ?: false"
    :oauth="[]"
    title="Sign in"
    subtitle="Enter your details to access your account"
/>
