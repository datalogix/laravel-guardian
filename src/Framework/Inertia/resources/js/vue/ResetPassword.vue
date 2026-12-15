<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Alert from "./components/Alert.vue";
import AuthLayout from "./components/AuthLayout.vue";
import Button from "./components/Button.vue";
import Field from "./components/Field.vue";
import IdentifierField from "./components/IdentifierField.vue";
import type { IdentifierField as IdentifierFieldMetadata } from "./components/types";
import { useTranslator } from "./components/useTranslator";
import { useFocusOnError } from "./components/useFocusOnError";

const t = useTranslator();
const focusOnError = useFocusOnError();

const props = defineProps<{
  identifierField: IdentifierFieldMetadata;
  token: string;
  identifier: string;
  status: string | null;
  endpoints: { submit: string };
}>();

const form = useForm({
  token: props.token,
  identifier: props.identifier,
  password: "",
  password_confirmation: "",
});

function submit() {
  form.post(props.endpoints.submit, {
    onError: focusOnError,
    onFinish: () => form.reset("password", "password_confirmation"),
  });
}
</script>

<template>
  <AuthLayout
    :title="t('Reset your password')"
    :description="t('Choose a new password for your account')"
    :status="status"
  >
    <form ref="formElement" class="space-y-4" @submit.prevent="submit">
      <!-- tabindex="-1": the token has no field, so focusOnError focuses this alert. -->
      <Alert v-if="form.errors.token" variant="danger" tabindex="-1">{{
        form.errors.token
      }}</Alert>

      <IdentifierField
        v-model="form.identifier"
        :field="identifierField"
        :error="form.errors.identifier"
        :autofocus="!identifier"
      />

      <Field
        v-model="form.password"
        name="password"
        :label="t('New password')"
        type="password"
        autocomplete="new-password"
        :error="form.errors.password"
        :autofocus="!!identifier"
      />

      <Field
        v-model="form.password_confirmation"
        name="password_confirmation"
        :label="t('Confirm new password')"
        type="password"
        autocomplete="new-password"
        :error="form.errors.password_confirmation"
      />

      <Button type="submit" full :processing="form.processing">{{
        t("Reset password")
      }}</Button>
    </form>
  </AuthLayout>
</template>
