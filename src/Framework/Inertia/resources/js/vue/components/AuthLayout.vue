<script setup lang="ts">
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import Alert from "./Alert.vue";
import GuardianSlot from "./GuardianSlot.vue";
import { alertVariant } from "./status";
import type { GuardianPageProps } from "./types";

const props = withDefaults(
  defineProps<{
    title: string;
    description?: string;
    status?: string | null;
    /** That of the page by default; a page telling a status of its own gives its type too. */
    statusType?: string | null;
    wide?: boolean;
  }>(),
  { wide: false },
);

const page = usePage<GuardianPageProps>();
const guardianPage = computed(() => page.props.guardianPage);
const statusVariant = computed(() =>
  alertVariant(
    props.statusType === undefined ? page.props.statusType : props.statusType,
  ),
);
</script>

<template>
  <Head :title="title" />

  <div
    class="flex min-h-screen flex-col items-center justify-center bg-zinc-50 px-4 py-10 dark:bg-zinc-950"
  >
    <div class="w-full" :class="wide ? 'max-w-2xl' : 'max-w-sm'">
      <GuardianSlot v-if="guardianPage" :place="`${guardianPage}.top`" />

      <div class="mb-6 text-center">
        <h1
          class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50"
        >
          {{ title }}
        </h1>
        <p
          v-if="description"
          class="mt-2 text-sm text-zinc-600 dark:text-zinc-400"
        >
          {{ description }}
        </p>
      </div>

      <!-- Always there: a screen reader tells what a request puts in a live region, not one that comes
            with it. -->
      <div :role="statusVariant === 'danger' ? 'alert' : 'status'">
        <Alert
          v-if="status"
          :variant="statusVariant"
          :live="false"
          class="mb-4"
          >{{ status }}</Alert
        >
      </div>

      <div
        class="space-y-6 rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900"
      >
        <GuardianSlot v-if="guardianPage" :place="`${guardianPage}.before`" />
        <slot />
        <GuardianSlot v-if="guardianPage" :place="`${guardianPage}.after`" />
      </div>

      <div
        v-if="$slots.footer"
        class="mt-4 text-center text-sm text-zinc-600 dark:text-zinc-400"
      >
        <slot name="footer" />
      </div>
    </div>
  </div>
</template>
