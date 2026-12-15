<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import AuthLayout from "./components/AuthLayout.vue";
import Button from "./components/Button.vue";
import IdentifierField from "./components/IdentifierField.vue";
import type { IdentifierField as IdentifierFieldMetadata } from "./components/types";
import TextLink from "./components/TextLink.vue";
import { useTranslator } from "./components/useTranslator";
import { useFocusOnError } from "./components/useFocusOnError";

const t = useTranslator();
const focusOnError = useFocusOnError();

const props = defineProps<{
  identifierField: IdentifierFieldMetadata;
  description: string;
  loginUrl: string | null;
  status: string | null;
  endpoints: { submit: string };
}>();

const form = useForm({ identifier: "" });

function submit() {
  form.post(props.endpoints.submit, { onError: focusOnError });
}
</script>

<template>
  <AuthLayout
    :title="t('Forgot your password?')"
    :description="description"
    :status="status"
  >
    <form ref="formElement" class="space-y-4" @submit.prevent="submit">
      <IdentifierField
        v-model="form.identifier"
        :field="identifierField"
        :error="form.errors.identifier"
        autofocus
      />

      <Button type="submit" full :processing="form.processing">{{
        t("Send reset link")
      }}</Button>
    </form>

    <template v-if="loginUrl" #footer>
      {{ t("Remembered your password?") }}
      <TextLink :href="loginUrl">
        {{ t("Log in") }}
      </TextLink>
    </template>
  </AuthLayout>
</template>
