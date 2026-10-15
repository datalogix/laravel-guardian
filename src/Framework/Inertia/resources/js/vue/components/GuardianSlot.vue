<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import { computed, type Component } from 'vue'

// The components of the plugins and of the application, published to the slots folder next to the pages.
const components = import.meta.glob<Component>('../slots/*.vue', { eager: true, import: 'default' })

const props = defineProps<{ name: string }>()
const page = usePage<{ slots?: Record<string, string[]> }>()
const resolved = computed(() =>
    (page.props.slots?.[props.name] ?? []).flatMap((component) => components[`../slots/${component}.vue`] ?? []),
)
</script>

<template>
    <component :is="component" v-for="(component, index) in resolved" :key="index" />
</template>
