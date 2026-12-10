<script setup lang="ts">
import { PackageSearch } from 'lucide-vue-next';

interface Props {
    class?: string;
    variant?: 'default' | 'sidebar';
}

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <div :class="['flex items-center gap-2 sm:gap-3', $props.class]">
        <span
            class="flex size-9 shrink-0 items-center justify-center rounded-xl shadow-sm sm:size-10"
            :class="$props.variant === 'sidebar' ? 'bg-sidebar-primary text-sidebar-primary-foreground' : 'bg-primary text-primary-foreground'"
        >
            <PackageSearch class="size-5" aria-hidden="true" />
        </span>
        <span class="grid min-w-0 text-left" :class="$props.variant === 'sidebar' ? 'text-sidebar-foreground' : 'text-foreground'">
            <span class="truncate text-xs font-semibold leading-tight sm:text-sm">
                <span class="sm:hidden">Lost &amp; Found</span>
                <span class="hidden sm:inline">Campus Lost &amp; Found</span>
            </span>
            <span
                class="hidden truncate text-[11px] leading-tight sm:block"
                :class="$props.variant === 'sidebar' ? 'text-sidebar-foreground/70' : 'text-muted-foreground'"
            >
                University community
            </span>
        </span>
    </div>
</template>
