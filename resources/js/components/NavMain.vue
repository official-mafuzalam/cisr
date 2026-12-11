<script setup lang="ts">
import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    items: NavItem[];
}>();

const page = usePage();

// route() returns absolute URLs while page.url is a path, so compare pathnames only.
const toPath = (href: string) => new URL(href, window.location.origin).pathname.replace(/\/+$/, '') || '/';

// Highlight the most specific item whose path matches the current page or one of its sub-pages
// (e.g. /requests/create → "New request", /requests/12 → "Requests", /lost-found/5/edit → "Lost & Found").
const activeHref = computed(() => {
    const current = toPath(page.url);
    let best: string | null = null;
    let bestLength = -1;

    for (const item of props.items) {
        const path = toPath(item.href);
        if ((current === path || current.startsWith(`${path}/`)) && path.length > bestLength) {
            best = item.href;
            bestLength = path.length;
        }
    }

    return best;
});

const isActive = (href: string) => href === activeHref.value;
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel>Campus services</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton as-child :is-active="isActive(item.href)">
                    <Link :href="item.href">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                        <span
                            v-if="item.badge"
                            class="ml-auto flex min-w-5 items-center justify-center rounded-full bg-sidebar-primary px-1.5 py-0.5 text-[10px] font-semibold leading-none text-sidebar-primary-foreground"
                            :aria-label="`${item.badge} unread notifications`"
                        >
                            {{ item.badge > 99 ? '99+' : item.badge }}
                        </span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
