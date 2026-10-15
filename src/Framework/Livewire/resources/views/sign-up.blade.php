@php($field = $identifierKey->field())
<tk:page.auth.sign-up
    identifier:name="login"
    :identifier="$identifierKey->value"
    :identifier:label="$field['label']"
    :identifier:placeholder="$field['placeholder']"
    :identifier:autocomplete="$field['autocomplete']"
    :identifier:mask="$field['mask']"
    :login-url="guardian()->loginUrl() ?: false"
    :terms="guardian()->getSignUpTermsUrl() ?: false"
    :oauth="[]"
    subtitle="Enter your details to get started"
    password-confirmation:label="Confirm password"
/>
