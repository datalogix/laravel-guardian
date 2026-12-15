<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, watch, type Component } from "vue";
import type { GuardianPageProps } from "./types";

// The components of the plugins and of the application, published to the slots folder next to the pages.
const components = import.meta.glob<Component>("../slots/*.vue", {
  eager: true,
  import: "default",
});

const props = defineProps<{ place: string }>();
const page = usePage<GuardianPageProps>();
const names = computed(() => page.props.slots?.[props.place] ?? []);
// A component the server names but no file of the folder has, like one of a plugin not published yet.
const missing = computed(() =>
  names.value.filter((name) => !components[`../slots/${name}.vue`]).join(", "),
);

// Once per page: a refused submit gives the page new props, but the same missing components.
watch(
  missing,
  (value) => {
    if (value && import.meta.env.DEV) {
      console.warn(
        `Guardian: the ${props.place} slot has no component in ../slots for ${value}.`,
      );
    }
  },
  { immediate: true },
);

const slotComponents = computed(() =>
  names.value.flatMap((name) => {
    const found = components[`../slots/${name}.vue`];

    return found ? [{ name, component: found }] : [];
  }),
);
</script>

<template>
  <!-- The same component can be in a slot more than once: the list only changes with the page, so its position is a
    stable key. -->
  <component
    :is="slotComponent.component"
    v-for="(slotComponent, index) in slotComponents"
    :key="`${slotComponent.name}-${index}`"
  />
</template>
