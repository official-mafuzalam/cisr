<script setup lang="ts">
import PageHeading from '@/components/PageHeading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';

interface RequestRow {
    id: number;
    ticket_no: string;
    title: string;
    status: string;
    priority: string;
    created_at: string;
    due_at: string | null;
    category: { id: number; name: string };
    department: { id: number; name: string };
    handler: { id: number; name: string } | null;
}

interface PageLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PageData<T> {
    data: T[];
    links: PageLink[];
    current_page: number;
    last_page: number;
    total: number;
}

const props = defineProps<{
    requests: PageData<RequestRow>;
    filters: { status?: string; q?: string };
    statuses: { value: string; label: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Requests', href: '/requests' },
];

const filterForm = useForm({
    status: props.filters.status ?? '',
    q: props.filters.q ?? '',
});

const applyFilters = () => {
    router.get(
        route('requests.index'),
        { status: filterForm.status || undefined, q: filterForm.q || undefined },
        { preserveState: true, replace: true },
    );
};

const displayDate = (value: string | null) => (value ? new Date(value).toLocaleDateString() : '—');
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Requests" />

        <main class="page-shell">
            <PageHeading
                eyebrow="Campus services"
                title="Campus request history"
                description="Review campus issue and service requests and follow updates from support teams."
            >
                <template #actions>
                    <Link
                        :href="route('requests.create')"
                        class="rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90"
                    >
                        New request
                    </Link>
                </template>
            </PageHeading>

            <form class="page-card flex flex-wrap gap-3 p-4" @submit.prevent="applyFilters">
                <input
                    v-model="filterForm.q"
                    type="search"
                    maxlength="100"
                    placeholder="Search ticket or title"
                    class="h-11 min-w-56 rounded-xl border border-input bg-background px-3 text-sm"
                />
                <select v-model="filterForm.status" class="h-11 rounded-xl border border-input bg-background px-3 text-sm">
                    <option value="">All statuses</option>
                    <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                </select>
                <button type="submit" class="h-11 rounded-xl border border-border bg-card px-4 text-sm font-semibold hover:bg-muted">Filter</button>
            </form>

            <div class="page-table-wrap">
                <table class="page-table min-w-[760px]">
                    <thead class="bg-muted/50 text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">Ticket</th>
                            <th class="px-4 py-3 font-medium">Title</th>
                            <th class="px-4 py-3 font-medium">Category</th>
                            <th class="px-4 py-3 font-medium">Priority</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium">Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="item in requests.data" :key="item.id">
                            <td class="whitespace-nowrap px-4 py-3">
                                <Link
                                    :href="route('requests.show', { serviceRequest: item.id })"
                                    class="font-medium text-primary underline-offset-4 hover:underline"
                                >
                                    {{ item.ticket_no }}
                                </Link>
                            </td>
                            <td class="max-w-xs truncate px-4 py-3">{{ item.title }}</td>
                            <td class="px-4 py-3">{{ item.category.name }}</td>
                            <td class="px-4 py-3 capitalize">{{ item.priority }}</td>
                            <td class="px-4 py-3 capitalize">{{ item.status.replaceAll('_', ' ') }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ displayDate(item.due_at) }}</td>
                        </tr>
                        <tr v-if="requests.data.length === 0">
                            <td colspan="6" class="px-4 py-10 text-center text-muted-foreground">No requests found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <footer class="flex flex-wrap items-center justify-between gap-3 text-sm">
                <p class="text-muted-foreground">Page {{ requests.current_page }} of {{ requests.last_page }} · {{ requests.total }} total</p>
                <nav aria-label="Pagination" class="page-pagination gap-1">
                    <Link
                        v-for="link in requests.links"
                        :key="link.label"
                        :href="link.url ?? route('requests.index')"
                        :preserve-scroll="true"
                        class="rounded border px-3 py-1.5"
                        :class="{ 'bg-primary text-primary-foreground': link.active, 'pointer-events-none opacity-50': !link.url }"
                    >
                        {{ link.label.replace(/&laquo;|&raquo;/g, '').trim() }}
                    </Link>
                </nav>
            </footer>
        </main>
    </AppLayout>
</template>
