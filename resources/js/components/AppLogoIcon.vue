<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    className?: HTMLAttributes['class'];
}

defineProps<Props>();
</script>

<template>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" :class="className" v-bind="$attrs" fill="none">
        <path d="M4 14 20 5l16 9H4Z" fill="currentColor" />
        <path d="M7 17h26M5 34h30M8 31h24M11 18v12m6-12v12m6-12v12m6-12v12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
        <path d="M3 35h34v3H3z" fill="currentColor" />
    </svg>
</template>
