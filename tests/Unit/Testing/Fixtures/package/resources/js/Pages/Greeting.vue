<script setup lang="ts">
// t('Only an example')
/* t("Another example") */
</script>

<template>
    <h1>{{ t('Hello, :name') }}</h1>
    <p>{{ t("It's here") }}</p>
    <p>{{ t('Log in') }}</p>
    <p>{{ t(`Welcome back`) }}</p>
    <p>{{ t(`Welcome back, ${name}`) }}</p>
</template>
