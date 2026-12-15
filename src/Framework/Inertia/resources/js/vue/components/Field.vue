<script setup lang="ts">
import { computed, onMounted, useTemplateRef, type HTMLAttributes } from "vue";
import { applyMask, maskInput } from "./mask";

// The other attributes, like a `maxlength`, go to the input, not to its wrapper.
defineOptions({ inheritAttrs: false });

const props = withDefaults(
  defineProps<{
    label: string;
    name: string;
    /** By default its name: the label and the error follow it. */
    id?: string;
    type?: string;
    error?: string;
    autocomplete?: string;
    inputmode?: HTMLAttributes["inputmode"];
    placeholder?: string;
    mask?: string;
    autofocus?: boolean;
    required?: boolean;
    /** The caller's description, read after the error. */
    ariaDescribedby?: string;
  }>(),
  { type: "text", required: true },
);

const model = defineModel<string>({ required: true });
const input = useTemplateRef<HTMLInputElement>("input");
const inputId = computed(() => props.id ?? props.name);
const describedBy = computed(
  () =>
    [props.error ? `${inputId.value}-error` : null, props.ariaDescribedby]
      .filter(Boolean)
      .join(" ") || undefined,
);

// The browser focuses an `autofocus` field only when the document loads, not on the pages Inertia visits after it.
onMounted(() => {
  if (props.autofocus) {
    input.value?.focus();
  }
});

// Written back to the input too: when masking leaves the model as it was, Vue would not render it again.
function update(event: Event) {
  model.value = maskInput(event.target as HTMLInputElement, props.mask);
}
</script>

<template>
  <div class="space-y-1.5">
    <label
      :for="inputId"
      class="block text-sm font-medium text-zinc-700 dark:text-zinc-200"
      >{{ label }}</label
    >

    <input
      v-bind="$attrs"
      :id="inputId"
      ref="input"
      :value="applyMask(model, mask)"
      :name="name"
      :type="type"
      :autocomplete="autocomplete"
      :inputmode="inputmode"
      :placeholder="placeholder"
      :required="required"
      :autofocus="autofocus"
      :aria-invalid="error ? 'true' : undefined"
      :aria-describedby="describedBy"
      class="block w-full rounded-md border bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm placeholder:text-zinc-400 focus:ring-2 focus:outline-none dark:bg-zinc-950 dark:text-zinc-100"
      :class="
        error
          ? 'border-red-500 focus:ring-red-500/30'
          : 'border-zinc-300 focus:ring-zinc-900/20 dark:border-zinc-700 dark:focus:ring-white/20'
      "
      @input="update"
    />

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
