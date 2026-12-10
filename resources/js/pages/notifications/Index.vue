<script setup lang="ts">
import PageHeading from '@/components/PageHeading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, SafeNotification, SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Bell, CheckCheck, Circle } from 'lucide-vue-next';
import { computed } from 'vue';

interface NotificationPage {
    data: SafeNotification[];
    current_page: number;
    last_page: number;
    total: number;
    links: { label: string; url: string | null; active: boolean }[];
}

const props = defineProps<{
    notifications: NotificationPage;
    unreadCount: number;
}>();

const page = usePage<SharedData>();
const sharedNotifications = computed(() => page.props.notifications as unknown as { unreadCount?: number; recent?: SafeNotification[] });
const recentNotifications = computed(() => sharedNotifications.value.recent ?? props.notifications.data.slice(0, 5));
const sharedUnreadCount = computed(() => sharedNotifications.value.unreadCount ?? props.unreadCount);
const remainingNotifications = computed(() => {
    const recentIds = new Set(recentNotifications.value.map((notification) => notification.id));
    return props.notifications.data.filter((notification) => !recentIds.has(notification.id));
});

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Notifications', href: route('notifications.index') },
];

const markRead = (notification: SafeNotification) => {
    router.post(route('notifications.read', { notification: notification.id }), {}, { preserveScroll: true });
};

const markAllRead = () => {
    router.post(route('notifications.read-all'), {}, { preserveScroll: true });
};

const openNotification = (notification: SafeNotification) => {
    router.post(route('notifications.open', { notification: notification.id }), {}, { preserveScroll: true });
};

const displayDate = (value: string | null) => (value ? new Date(value).toLocaleString() : '—');
const pageLabel = (label: string) => label.replace('&laquo;', '‹').replace('&raquo;', '›');
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Notifications" />

        <main class="page-shell">
            <PageHeading eyebrow="Campus workspace" title="Notifications" description="Recent updates about requests you can access.">
                <template #actions>
                    <button
                        type="button"
                        :disabled="sharedUnreadCount === 0"
                        class="inline-flex items-center gap-2 rounded-xl border border-border bg-card px-4 py-2.5 text-sm font-semibold hover:bg-muted disabled:cursor-not-allowed disabled:opacity-50"
                        @click="markAllRead"
                    >
                        <CheckCheck class="size-4" aria-hidden="true" />
                        Mark all as read
                    </button>
                </template>
            </PageHeading>

            <section class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center" aria-label="Notification summary">
                <div class="page-card flex items-center gap-4 p-5">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                        <Bell class="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <p class="text-sm text-muted-foreground">Unread notifications</p>
                        <p class="text-2xl font-semibold tabular-nums">{{ sharedUnreadCount }}</p>
                    </div>
                </div>
                <p class="text-sm text-muted-foreground">{{ notifications.total }} total notifications</p>
            </section>

            <section v-if="recentNotifications.length" class="grid gap-3" aria-labelledby="recent-heading">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="recent-heading" class="text-lg font-semibold">Recent updates</h2>
                    <span class="text-xs text-muted-foreground">Latest five</span>
                </div>
                <article
                    v-for="notification in recentNotifications"
                    :key="`recent-${notification.id}`"
                    class="page-card flex min-w-0 gap-3 p-4 sm:p-5"
                >
                    <Circle
                        class="mt-1 size-3 shrink-0"
                        :class="notification.read_at ? 'text-muted-foreground/40' : 'fill-primary text-primary'"
                        aria-hidden="true"
                    />
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <h3 class="font-semibold">{{ notification.title }}</h3>
                            <span class="rounded-full bg-muted px-2.5 py-1 text-xs">{{ notification.ticket_no }}</span>
                            <span v-if="!notification.read_at" class="text-xs font-medium text-primary">Unread</span>
                        </div>
                        <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-muted-foreground">{{ notification.message }}</p>
                        <time class="mt-2 block text-xs text-muted-foreground">{{ displayDate(notification.created_at) }}</time>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-2">
                        <button
                            type="button"
                            class="text-sm font-semibold text-primary underline-offset-4 hover:underline"
                            @click="openNotification(notification)"
                        >
                            Open request
                        </button>
                        <button
                            v-if="!notification.read_at"
                            type="button"
                            class="text-xs text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                            @click="markRead(notification)"
                        >
                            Mark read
                        </button>
                    </div>
                </article>
            </section>

            <section v-if="remainingNotifications.length" class="grid gap-3" aria-labelledby="all-notifications-heading">
                <h2 id="all-notifications-heading" class="text-lg font-semibold">All notifications</h2>
                <article v-for="notification in remainingNotifications" :key="notification.id" class="page-card flex min-w-0 gap-3 p-4 sm:p-5">
                    <Circle
                        class="mt-1 size-3 shrink-0"
                        :class="notification.read_at ? 'text-muted-foreground/40' : 'fill-primary text-primary'"
                        aria-hidden="true"
                    />
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <h3 class="font-semibold">{{ notification.title }}</h3>
                            <span class="rounded-full bg-muted px-2.5 py-1 text-xs">{{ notification.ticket_no }}</span>
                            <span v-if="!notification.read_at" class="text-xs font-medium text-primary">Unread</span>
                        </div>
                        <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-muted-foreground">{{ notification.message }}</p>
                        <time class="mt-2 block text-xs text-muted-foreground">{{ displayDate(notification.created_at) }}</time>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-2">
                        <button
                            type="button"
                            class="text-sm font-semibold text-primary underline-offset-4 hover:underline"
                            @click="openNotification(notification)"
                        >
                            Open request
                        </button>
                        <button
                            v-if="!notification.read_at"
                            type="button"
                            class="text-xs text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                            @click="markRead(notification)"
                        >
                            Mark read
                        </button>
                    </div>
                </article>
            </section>

            <div v-if="notifications.data.length === 0 && recentNotifications.length === 0" class="page-empty flex flex-col items-center py-12">
                <span class="flex size-12 items-center justify-center rounded-xl bg-muted text-muted-foreground">
                    <Bell class="size-5" aria-hidden="true" />
                </span>
                <h3 class="mt-4 font-semibold">You’re all caught up</h3>
                <p class="mt-1 max-w-md leading-6">Request updates will appear here when there is news to share.</p>
                <Link :href="route('requests.index')" class="mt-4 font-semibold text-primary hover:underline">View requests</Link>
            </div>

            <nav v-if="notifications.last_page > 1" class="page-pagination" aria-label="Notification pagination">
                <Link
                    v-for="link in notifications.links"
                    :key="link.label"
                    :href="link.url ?? route('notifications.index')"
                    class="rounded-lg border border-border bg-card px-3 py-2 text-sm hover:bg-muted"
                    :class="{ 'bg-primary text-primary-foreground': link.active, 'pointer-events-none opacity-50': !link.url }"
                >
                    {{ pageLabel(link.label) }}
                </Link>
            </nav>
        </main>
    </AppLayout>
</template>
