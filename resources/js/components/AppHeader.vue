<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import UserMenuContent from '@/components/UserMenuContent.vue';
import type { BreadcrumbItem, NavItem, SharedData, User } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, ChartNoAxesCombined, ClipboardList, LayoutGrid, PackageSearch } from 'lucide-vue-next';
import { computed } from 'vue';

interface Props {
    breadcrumbs?: BreadcrumbItem[];
}

const props = withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user as User);
const navItems = computed<NavItem[]>(() => [
    { title: 'Dashboard', href: route('dashboard'), icon: LayoutGrid },
    { title: 'Requests', href: route('requests.index'), icon: ClipboardList },
    { title: 'Notifications', href: route('notifications.index'), icon: Bell },
    { title: 'Lost & Found', href: route('lost-found.index'), icon: PackageSearch },
    ...(['supervisor', 'admin'].includes(user.value.role)
        ? [{ title: 'CISRS reports', href: route('admin.reports.index'), icon: ChartNoAxesCombined }]
        : []),
    ...(user.value.role === 'admin'
        ? [
              { title: 'Users', href: route('admin.users.index'), icon: ClipboardList },
              { title: 'Departments', href: route('admin.departments.index'), icon: ClipboardList },
              { title: 'Categories', href: route('admin.categories.index'), icon: ClipboardList },
              { title: 'Locations', href: route('admin.locations.index'), icon: ClipboardList },
              { title: 'Item moderation', href: route('admin.lost-found.index'), icon: PackageSearch },
          ]
        : []),
]);

const isCurrentRoute = (url: string) => page.url === url || page.url.startsWith(`${url}?`);
</script>

<template>
    <header class="border-b border-border bg-card/95">
        <div class="mx-auto flex min-h-16 w-full max-w-7xl items-center gap-4 px-4 py-3 md:px-8">
            <Link :href="route('dashboard')" aria-label="CISRS dashboard" class="min-w-0">
                <AppLogo />
            </Link>
            <nav class="ml-auto hidden min-w-0 flex-1 items-center justify-center gap-1 overflow-x-auto lg:flex" aria-label="Main navigation">
                <Link
                    v-for="item in navItems"
                    :key="item.title"
                    :href="item.href"
                    class="inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium hover:bg-muted"
                    :class="isCurrentRoute(item.href) ? 'bg-muted text-foreground' : 'text-muted-foreground'"
                >
                    <component :is="item.icon" class="size-4" aria-hidden="true" />
                    {{ item.title }}
                </Link>
            </nav>
            <DropdownMenu>
                <DropdownMenuTrigger
                    class="rounded-lg border border-border px-3 py-2 text-sm font-medium hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                    {{ user.name }}
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-56">
                    <UserMenuContent :user="user" />
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
        <nav class="flex gap-1 overflow-x-auto border-t border-border/70 px-4 py-2 lg:hidden" aria-label="Mobile main navigation">
            <Link
                v-for="item in navItems"
                :key="item.title"
                :href="item.href"
                class="inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium hover:bg-muted"
                :class="isCurrentRoute(item.href) ? 'bg-muted text-foreground' : 'text-muted-foreground'"
            >
                <component :is="item.icon" class="size-4" aria-hidden="true" />
                {{ item.title }}
            </Link>
        </nav>
        <nav
            v-if="props.breadcrumbs.length > 1"
            class="mx-auto flex w-full max-w-7xl gap-2 overflow-x-auto px-4 py-3 text-sm text-muted-foreground md:px-8"
            aria-label="Breadcrumb"
        >
            <template v-for="(item, index) in props.breadcrumbs" :key="item.href">
                <span v-if="index" aria-hidden="true">/</span>
                <Link v-if="index < props.breadcrumbs.length - 1" :href="item.href" class="shrink-0 hover:text-foreground">{{ item.title }}</Link>
                <span v-else class="shrink-0 text-foreground" aria-current="page">{{ item.title }}</span>
            </template>
        </nav>
    </header>
</template>
