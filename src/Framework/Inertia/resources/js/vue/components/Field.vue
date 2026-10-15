<script setup lang="ts">
withDefaults(
    defineProps<{
        label: string
        name: string
        type?: string
        error?: string
        autocomplete?: string
        inputmode?: 'email' | 'numeric' | 'text'
        placeholder?: string
        autofocus?: boolean
    }>(),
    { type: 'text', autofocus: false },
)

const model = defineModel<string>({ required: true })
</script>

<template>
    <div class="space-y-1.5">
        <label :for="name" class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">{{ label }}</label>

        <input
            :id="name"
            v-model="model"
            :name="name"
            :type="type"
            :autocomplete="autocomplete"
            :inputmode="inputmode"
            :placeholder="placeholder"
            required
            :autofocus="autofocus"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error ? `${name}-error` : undefined"
            class="block w-full rounded-md border bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm placeholder:text-zinc-400 focus:outline-none focus:ring-2 dark:bg-zinc-950 dark:text-zinc-100"
            :class="
                error
                    ? 'border-red-500 focus:ring-red-500/30'
                    : 'border-zinc-300 focus:ring-zinc-900/20 dark:border-zinc-700 dark:focus:ring-white/20'
            "
        />

        <p v-if="error" :id="`${name}-error`" role="alert" class="text-sm text-red-600 dark:text-red-400">{{ error }}</p>
    </div>
</template>
