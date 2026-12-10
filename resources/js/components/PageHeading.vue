<script setup lang="ts">
withDefaults(
    defineProps<{
        title: string;
        description?: string;
        eyebrow?: string;
    }>(),
    {
        eyebrow: 'CISRS · Campus services',
    },
);
</script>

<template>
    <header class="page-heading">
        <div class="page-heading__copy">
            <p v-if="eyebrow" class="page-eyebrow">{{ eyebrow }}</p>
            <h1 class="page-title">{{ title }}</h1>
            <p v-if="description" class="page-description">{{ description }}</p>
        </div>
        <div v-if="$slots.actions" class="page-heading__actions">
            <slot name="actions" />
        </div>
    </header>
</template>
