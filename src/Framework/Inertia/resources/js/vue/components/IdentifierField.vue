<script setup lang="ts">
import Field from "./Field.vue";
import type { IdentifierField } from "./types";

// The other attributes, like an `error`, an `id` or `autofocus`, go to the Field.
withDefaults(
  defineProps<{
    /** The `identifierField` the page receives. */
    field: IdentifierField;
    name?: string;
  }>(),
  { name: "identifier" },
);

const model = defineModel<string>({ required: true });
</script>

<template>
  <Field
    v-model="model"
    :name="name"
    :label="field.label"
    :type="field.type"
    :autocomplete="field.autocomplete"
    :inputmode="field.inputmode"
    :mask="field.mask"
    :placeholder="field.placeholder"
  />
</template>
