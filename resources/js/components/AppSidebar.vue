<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, ChartNoAxesCombined, ClipboardList, LayoutGrid, MapPin, PackageSearch, Plus, Tags, Users } from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

const page = usePage<SharedData>();

const mainNavItems = computed<NavItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard', icon: LayoutGrid },
    { title: 'Requests', href: route('requests.index'), icon: ClipboardList },
    { title: 'New request', href: route('requests.create'), icon: Plus },
    {
        title: 'Notifications',
        href: route('notifications.index'),
        icon: Bell,
        badge: Number((page.props as SharedData & { unreadCount?: number }).unreadCount ?? page.props.notifications?.unreadCount ?? 0) || undefined,
    },
    { title: 'Lost & Found', href: route('lost-found.index'), icon: PackageSearch },
    ...(['supervisor', 'admin'].includes(page.props.auth.user.role)
        ? [{ title: 'CISRS reports', href: route('admin.reports.index'), icon: ChartNoAxesCombined }]
        : []),
    ...(page.props.auth.user.role === 'admin'
        ? [
              { title: 'User management', href: route('admin.users.index'), icon: Users },
              { title: 'Departments', href: route('admin.departments.index'), icon: ClipboardList },
              { title: 'Categories', href: route('admin.categories.index'), icon: Tags },
              { title: 'Locations', href: route('admin.locations.index'), icon: MapPin },
              { title: 'Lost & Found moderation', href: route('admin.lost-found.index'), icon: PackageSearch },
          ]
        : []),
]);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo variant="sidebar" />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
