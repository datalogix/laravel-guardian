<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
</script>

<template>
  <Link
    class="font-medium text-zinc-900 underline underline-offset-4 hover:no-underline dark:text-zinc-100"
  >
    <slot />
  </Link>
</template>
