<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import AuthLayout from "./components/AuthLayout.vue";
import Button from "./components/Button.vue";
import TextLink from "./components/TextLink.vue";
import { useTranslator } from "./components/useTranslator";

const t = useTranslator();

const props = defineProps<{
  logoutUrl: string | null;
  status: string | null;
  endpoints: { submit: string };
}>();

const form = useForm({});

function resend() {
  form.post(props.endpoints.submit);
}
</script>

<template>
  <AuthLayout
    :title="t('Verify your email')"
    :description="
      t(
        'Click the link we emailed you to verify your address. Didn\'t get it? We can send you another.',
      )
    "
    :status="status"
  >
    <form class="space-y-4" @submit.prevent="resend">
      <Button type="submit" full :processing="form.processing">{{
        t("Resend verification email")
      }}</Button>
    </form>

    <template v-if="logoutUrl" #footer>
      <TextLink :href="logoutUrl" method="post">{{ t("Log out") }}</TextLink>
    </template>
  </AuthLayout>
</template>
