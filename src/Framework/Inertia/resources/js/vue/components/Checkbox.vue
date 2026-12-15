<script setup lang="ts">
import { computed } from "vue";

// The other attributes, like a `required`, go to the input, not to its wrapper.
defineOptions({ inheritAttrs: false });

const props = defineProps<{
  name: string;
  /** By default its name: the label and the error follow it. */
  id?: string;
  error?: string;
  /** The caller's description, read after the error. */
  ariaDescribedby?: string;
}>();

const model = defineModel<boolean>({ required: true });
const inputId = computed(() => props.id ?? props.name);
const describedBy = computed(
  () =>
    [props.error ? `${inputId.value}-error` : null, props.ariaDescribedby]
      .filter(Boolean)
      .join(" ") || undefined,
);
</script>

<template>
  <div class="space-y-1.5">
    <label
      :for="inputId"
      class="flex items-start gap-2 text-sm text-zinc-700 dark:text-zinc-300"
    >
      <input
        v-bind="$attrs"
        :id="inputId"
        v-model="model"
        type="checkbox"
        :name="name"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="describedBy"
        class="mt-0.5 h-4 w-4 accent-zinc-900 dark:accent-zinc-100"
      />
      <span><slot /></span>
    </label>

    <p
      v-if="error"
      :id="`${inputId}-error`"
      role="alert"
      class="text-sm text-red-600 dark:text-red-400"
    >
      {{ error }}
    </p>
  </div>
</template>
