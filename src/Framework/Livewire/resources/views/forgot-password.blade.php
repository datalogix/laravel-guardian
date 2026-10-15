@php($field = $identifierKey->field())
<tk:page.auth.forgot-password
    identifier:name="login"
    :identifier="$identifierKey->value"
    :identifier:label="$field['label']"
    :identifier:placeholder="$field['placeholder']"
    :identifier:autocomplete="$field['autocomplete']"
    :identifier:mask="$field['mask']"
    :subtitle="$field['forgotPasswordDescription']"
    :login-url="guardian()->loginUrl() ?: false"
    title="Forgot your password?"
    submit:label="Send reset link"
/>
