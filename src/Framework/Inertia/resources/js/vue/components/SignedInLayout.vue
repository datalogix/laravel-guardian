<script setup lang="ts">
import AuthLayout from './AuthLayout.vue'

// The pages of a signed-in user's account. Replace it with the layout of your application, with its menu.
defineProps<{
    title: string
    description?: string
    status?: string | null
    wide?: boolean
}>()
</script>

<template>
    <AuthLayout :title="title" :description="description" :status="status" :wide="wide">
        <slot />

        <template v-if="$slots.footer" #footer>
            <slot name="footer" />
        </template>
    </AuthLayout>
</template>
