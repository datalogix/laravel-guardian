<script setup lang="ts">
import { Link, useForm } from "@inertiajs/vue3";
import AuthLayout from "./components/AuthLayout.vue";
import Button from "./components/Button.vue";
import Checkbox from "./components/Checkbox.vue";
import Field from "./components/Field.vue";
import IdentifierField from "./components/IdentifierField.vue";
import type { IdentifierField as IdentifierFieldMetadata } from "./components/types";
import TextLink from "./components/TextLink.vue";
import { useTranslator } from "./components/useTranslator";
import { useFocusOnError } from "./components/useFocusOnError";

const t = useTranslator();
const focusOnError = useFocusOnError();

const props = defineProps<{
  identifierField: IdentifierFieldMetadata;
  forgotPasswordUrl: string | null;
  registerUrl: string | null;
  status: string | null;
  endpoints: { submit: string };
}>();

const form = useForm({ identifier: "", password: "", remember: false });

function submit() {
  form.post(props.endpoints.submit, {
    onError: focusOnError,
    onFinish: () => form.reset("password"),
  });
}
</script>

<template>
  <AuthLayout
    :title="t('Log in')"
    :description="t('Enter your details to access your account')"
    :status="status"
  >
    <form ref="formElement" class="space-y-4" @submit.prevent="submit">
      <IdentifierField
        v-model="form.identifier"
        :field="identifierField"
        :error="form.errors.identifier"
        autofocus
      />

      <div class="space-y-1.5">
        <Field
          v-model="form.password"
          name="password"
          :label="t('Password')"
          type="password"
          autocomplete="current-password"
          :error="form.errors.password"
        />
        <div v-if="forgotPasswordUrl" class="text-right text-sm">
          <Link
            :href="forgotPasswordUrl"
            class="text-zinc-600 underline underline-offset-4 hover:no-underline dark:text-zinc-400"
          >
            {{ t("Forgot your password?") }}
          </Link>
        </div>
      </div>

      <Checkbox v-model="form.remember" name="remember">{{
        t("Remember me")
      }}</Checkbox>

      <Button type="submit" full :processing="form.processing">{{
        t("Log in")
      }}</Button>
    </form>

    <template v-if="registerUrl" #footer>
      {{ t("Don't have an account?") }}
      <TextLink :href="registerUrl">
        {{ t("Register") }}
      </TextLink>
    </template>
  </AuthLayout>
</template>
