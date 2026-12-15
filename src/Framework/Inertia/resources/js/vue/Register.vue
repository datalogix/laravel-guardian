<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import AuthLayout from "./components/AuthLayout.vue";
import Button from "./components/Button.vue";
import Field from "./components/Field.vue";
import IdentifierField from "./components/IdentifierField.vue";
import GuardianSlot from "./components/GuardianSlot.vue";
import {
  RegisterFormProvider,
  type RegisterFormData,
} from "./components/registerForm";
import type { IdentifierField as IdentifierFieldMetadata } from "./components/types";
import TextLink from "./components/TextLink.vue";
import { useTranslator } from "./components/useTranslator";
import { useFocusOnError } from "./components/useFocusOnError";

const t = useTranslator();
const focusOnError = useFocusOnError();

const props = defineProps<{
  identifierField: IdentifierFieldMetadata;
  asksEmail: boolean;
  loginUrl: string | null;
  fields: RegisterFormData["fields"];
  status: string | null;
  endpoints: { submit: string };
}>();

const form = useForm<RegisterFormData>({
  name: "",
  identifier: "",
  email: "",
  password: "",
  password_confirmation: "",
  fields: props.fields,
});

function submit() {
  form
    .transform(({ email, ...payload }) =>
      props.asksEmail ? { ...payload, email } : payload,
    )
    .post(props.endpoints.submit, {
      onError: focusOnError,
      onFinish: () => form.reset("password", "password_confirmation"),
    });
}
</script>

<template>
  <AuthLayout
    :title="t('Create an account')"
    :description="t('Enter your details to get started')"
    :status="status"
  >
    <form ref="formElement" class="space-y-4" @submit.prevent="submit">
      <Field
        v-model="form.name"
        name="name"
        :label="t('Name')"
        autocomplete="name"
        :error="form.errors.name"
        autofocus
      />

      <IdentifierField
        v-model="form.identifier"
        :field="identifierField"
        :error="form.errors.identifier"
      />

      <Field
        v-if="asksEmail"
        v-model="form.email"
        name="email"
        :label="t('Email')"
        type="email"
        autocomplete="email"
        inputmode="email"
        placeholder="email@example.com"
        :error="form.errors.email"
      />

      <Field
        v-model="form.password"
        name="password"
        :label="t('Password')"
        type="password"
        autocomplete="new-password"
        :error="form.errors.password"
      />

      <Field
        v-model="form.password_confirmation"
        name="password_confirmation"
        :label="t('Confirm password')"
        type="password"
        autocomplete="new-password"
        :error="form.errors.password_confirmation"
      />

      <RegisterFormProvider :form="form">
        <GuardianSlot place="register.fields" />
      </RegisterFormProvider>

      <Button type="submit" full :processing="form.processing">{{
        t("Create account")
      }}</Button>
    </form>

    <template v-if="loginUrl" #footer>
      {{ t("Already have an account?") }}
      <TextLink :href="loginUrl">
        {{ t("Log in") }}
      </TextLink>
    </template>
  </AuthLayout>
</template>
